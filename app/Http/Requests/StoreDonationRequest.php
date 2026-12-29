<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Creator;
use App\Rules\TurnstileRule;
use App\Services\Media\MediaUploadService;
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
        $minGlobal = (int) config('donation.min_amount_global', 1000);
        $maxGlobal = (int) config('donation.max_amount_global', 10_000_000);
        $minAmount = max($minGlobal, (int) ($creator?->min_amount ?? $minGlobal));
        $maxMediaKb = app(MediaUploadService::class)->maxKilobytes();

        return [
            'username' => ['required', 'string', 'max:30', 'exists:creators,username'],
            'donor_name' => ['required', 'string', 'min:1', 'max:50'],
            'amount' => ['required', 'integer', "min:{$minAmount}", "max:{$maxGlobal}"],
            'payment_method' => ['required', 'string', 'in:'.implode(',', array_keys(config('donation.payment_methods', [])))],
            'card_token' => ['required_if:payment_method,credit_card', 'nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:'.($creator?->max_message_length ?? 200)],
            'media_type' => ['nullable', 'in:text,video_link,voice_note,audio'],
            'video_url' => ['nullable', 'string', 'max:500', 'required_if:media_type,video_link'],
            'media_category' => ['nullable', 'in:video,music'],
            'video_start_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'audio_file' => ['nullable', 'file', "max:{$maxMediaKb}", 'required_if:media_type,voice_note,audio'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'cf-turnstile-response' => [new TurnstileRule($this->ip(), 'donate')],
        ];
    }

    public function messages(): array
    {
        return [
            'video_url.required_if' => 'Masukkan link video terlebih dahulu.',
            'audio_file.required_if' => 'Pilih atau rekam file audio/voice note terlebih dahulu.',
            'audio_file.max' => 'Ukuran file audio melebihi batas maksimal yang diizinkan.',
        ];
    }
}
