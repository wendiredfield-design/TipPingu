<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Creator;
use App\Models\Donation;
use App\Rules\TurnstileRule;
use App\Services\DonationDiagnostics;
use App\Services\Media\MediaUploadService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('payment_method')) {
            $this->merge(['payment_method' => 'qris']);
        }
    }

    public function rules(): array
    {
        $creator = Creator::where('username', $this->string('username')->value())->first();
        $minGlobal = (int) config('donation.min_amount_global', 100);
        $maxGlobal = (int) config('donation.max_amount_global', 1_000_000_000_000);
        $mediaType = (string) $this->input('media_type', 'text');
        $minAmount = in_array($mediaType, ['video_link', 'voice_note'], true)
            ? max($minGlobal, (int) config('donation.mediashare_min_amount', 100))
            : max($minGlobal, (int) ($creator?->min_amount ?? $minGlobal));
        $maxMediaKb = app(MediaUploadService::class)->maxKilobytes();

        return [
            'username' => ['required', 'string', 'max:30', 'exists:creators,username'],
            'donor_name' => ['required', 'string', 'min:1', 'max:50'],
            'amount' => ['required', 'integer', "min:{$minAmount}", "max:{$maxGlobal}"],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys(config('donation.payment_methods', [])))],
            'card_token' => ['required_if:payment_method,credit_card', 'nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:'.($creator?->max_message_length ?? 200)],
            'media_type' => ['nullable', 'in:text,video_link,music,voice_note'],
            'video_url' => ['nullable', 'string', 'max:500', 'required_if:media_type,video_link,music'],
            'video_start_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'audio_file' => ['nullable', 'file', "max:{$maxMediaKb}", 'required_if:media_type,voice_note'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            // CAPTCHA is validated in after() so a spent token is not consumed when other fields fail.
            'cf-turnstile-response' => ['nullable', 'string', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->isPendingIdempotentReplay()) {
                app(DonationDiagnostics::class)->record('donation.turnstile.skipped', ['category' => 'idempotent_replay']);

                return;
            }

            $rule = new TurnstileRule($this->ip(), 'donate');
            $rule->validate('cf-turnstile-response', $this->input('cf-turnstile-response'), function (string $message) use ($validator): void {
                $validator->errors()->add('cf-turnstile-response', $message);
            });
        });

        $validator->after(function (Validator $validator): void {
            $mediaType = (string) $this->input('media_type', 'text');
            if ($mediaType === 'text') {
                return;
            }
            $creator = Creator::where('username', $this->string('username')->value())->first();
            if (! $creator) {
                return;
            }

            if ($mediaType === 'music') {
                if (! ($creator->music_enabled ?? true)) {
                    $validator->errors()->add('media_type', 'Request musik YouTube sedang dinonaktifkan oleh kreator.');

                    return;
                }
                $musicPrice = (int) ($creator->music_price ?? 20000);
                if ((int) $this->input('amount') < $musicPrice) {
                    $validator->errors()->add('amount', 'Minimal donasi untuk 1 request musik full durasi adalah Rp'.number_format($musicPrice, 0, ',', '.').'.');
                }
            } elseif (in_array($mediaType, ['video_link', 'voice_note'], true)) {
                if (! ($creator->mediashare_enabled ?? true)) {
                    $validator->errors()->add('media_type', 'Mediashare sedang dinonaktifkan oleh kreator.');

                    return;
                }
                $minMedia = max(100, (int) config('donation.mediashare_min_amount', 100));
                if ((int) $this->input('amount') < $minMedia) {
                    $validator->errors()->add('amount', 'Minimal donasi untuk mediashare adalah Rp'.number_format($minMedia, 0, ',', '.').'.');
                }
            }
        });
    }

    protected function failedValidation(Validator $validator)
    {
        app(DonationDiagnostics::class)->record('donation.validation.failed', [
            'fields' => array_keys($validator->errors()->messages()),
        ]);

        parent::failedValidation($validator);
    }

    private function isPendingIdempotentReplay(): bool
    {
        $key = trim((string) $this->header('Idempotency-Key', ''));
        if (! preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $key)) {
            return false;
        }

        $creatorId = Creator::where('username', $this->input('username'))->value('id');
        $donation = Donation::where('idempotency_key', $key)->first();
        $method = (string) ($this->input('payment_method') ?: 'qris');

        return $donation !== null
            && $donation->status->value === 'pending'
            && $creatorId !== null
            && $donation->creator_id === $creatorId
            && bccomp((string) $donation->requested_amount, (string) $this->input('amount'), 2) === 0
            && ($donation->payment_details['method'] ?? null) === $method;
    }

    public function messages(): array
    {
        return [
            'video_url.required_if' => 'Masukkan link video atau pilih lagu dari hasil pencarian YouTube terlebih dahulu.',
            'audio_file.required_if' => 'Pilih atau rekam file audio/voice note terlebih dahulu.',
            'audio_file.max' => 'Ukuran file audio melebihi batas maksimal yang diizinkan.',
            'media_file.required_if' => 'Pilih file gambar atau video terlebih dahulu.',
            'media_file.max' => 'Ukuran file media melebihi batas maksimal yang diizinkan.',
        ];
    }
}
