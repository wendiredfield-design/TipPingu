<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlEvent;
use App\Events\OverlayControlSkip;
use App\Events\OverlayTestAlert;
use App\Http\Requests\StorePayoutRequest;
use App\Mail\PayoutNotificationMail;
use App\Mail\WelcomeCreatorMail;
use App\Models\Creator;
use App\Models\User;
use App\Rules\TurnstileRule;
use App\Services\Media\CloudinaryService;
use App\Services\Payout\PayoutService;
use App\Services\Tts\TextToSpeechService;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreatorController
{
    public function register(Request $request): JsonResponse
    {
        // M-7: Normalize username and email BEFORE unique validation for consistent
        // case-insensitive behavior across both MariaDB and SQLite.
        $request->merge([
            'username' => is_string($request->input('username')) ? strtolower(trim($request->input('username'))) : $request->input('username'),
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $allowedBanks = implode(',', array_keys(config('donation.banks', [])));
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:creators,username'],
            'email' => ['required', 'email', 'max:255', 'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'bank_code' => ['nullable', 'string', "in:{$allowedBanks}"],
            'account_number' => ['nullable', 'required_with:bank_code', 'string', 'regex:/^\d{8,20}$/'],
            'account_holder' => ['nullable', 'required_with:bank_code', 'string', 'min:3', 'max:100'],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'register')],
        ], [
            'email.regex' => 'Pendaftaran hanya mendukung email @gmail.com.',
        ]);

        $hasPayoutAccount = ! empty($data['bank_code']) && ! empty($data['account_number']);

        [$user, $creator] = DB::transaction(function () use ($data, $hasPayoutAccount): array {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $creator = $user->creator()->create([
                'username' => $data['username'],
                'display_name' => trim($data['name']),
                'default_bank_code' => $hasPayoutAccount ? strtolower(trim((string) $data['bank_code'])) : null,
                'default_account_number' => $hasPayoutAccount ? preg_replace('/\D+/', '', (string) $data['account_number']) : null,
                'default_account_holder' => $hasPayoutAccount ? trim(strip_tags((string) ($data['account_holder'] ?? $data['name']))) : null,
                'auto_payout_enabled' => $hasPayoutAccount,
            ]);

            return [$user, $creator->fresh()];
        });

        $token = $this->issueToken($user);

        try {
            Mail::to($user->email)->send(new WelcomeCreatorMail($creator));
        } catch (\Throwable $e) {
            Log::warning('mail.welcome_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }

        return response()->json([
            'token' => $token,
            'expires_in_hours' => (int) config('donation.token_ttl_hours', 24),
            'creator' => $this->formatCreator($creator),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $data = $request->validate([
            'email' => ['required', 'email', 'regex:/^[A-Za-z0-9._%+-]+@gmail\.com$/i'],
            'password' => ['required', 'string'],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'login')],
        ], [
            'email.regex' => 'Login hanya mendukung email @gmail.com.',
        ]);

        $email = strtolower(trim($data['email']));
        $throttleKey = 'login-fail:'.sha1($email.'|'.($request->ip() ?? 'unknown'));

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
            ], 429)->header('Retry-After', (string) $seconds);
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 10);

            abort(401, 'Email atau password salah.');
        }

        RateLimiter::clear($throttleKey);

        $token = $this->issueToken($user);

        return response()->json([
            'token' => $token,
            'expires_in_hours' => (int) config('donation.token_ttl_hours', 24),
            'is_admin' => (bool) $user->is_admin,
            'creator' => $user->creator ? $this->formatCreator($user->creator) : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    public function me(Request $request, WalletService $wallet): JsonResponse
    {
        $creator = $this->requireCreator($request);

        return response()->json([
            'creator' => $this->formatCreator($creator),
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'profile_photo_url' => $request->user()->profile_photo_url,
                'is_admin' => (bool) $request->user()->is_admin,
            ],
            'balance' => $wallet->getBalance($creator),
            'banks' => config('donation.banks', []),
            'min_payout' => (int) config('donation.min_payout', 50_000),
            'payout_admin_fee' => (string) config('donation.payout_admin_fee', '2500.00'),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function donations(Request $request, WalletService $wallet): JsonResponse
    {
        $f = $request->validate([
            'status' => ['nullable', 'in:pending,paid,expired,failed,refunded'],
            'date' => ['nullable', 'date'],
        ]);
        $creator = $this->requireCreator($request);

        $page = $creator->donations()
            ->with('mediaAsset')
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['date'] ?? null, function ($q, $d): void {
                $day = Carbon::parse($d, config('app.timezone'));
                $q->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()]);
            })
            ->latest('id')
            ->paginate(30);

        $page->through(function ($d) {
            $arr = $d->toArray();
            $arr['media'] = $d->formattedMedia(60);

            return $arr;
        });

        $paidTotal = (string) ($creator->donations()->where('status', 'paid')->sum('net_amount') ?? '0');
        $paidCount = $creator->donations()->where('status', 'paid')->count();

        return response()->json($page->toArray() + [
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
            'overlay_mediashare_url' => url("/overlay/{$creator->overlay_token}/mediashare"),
            'overlay_music_url' => url("/overlay/{$creator->overlay_token}/music"),
            'donate_url' => url("/u/{$creator->username}"),
            'creator' => $this->formatCreator($creator),
            'summary' => [
                'balance' => $wallet->getBalance($creator),
                'paid_total_net' => bcadd($paidTotal, '0', 2),
                'paid_count' => $paidCount,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    public function wallet(Request $request, WalletService $wallet): JsonResponse
    {
        $creator = $this->requireCreator($request);

        $ledgers = $creator->walletLedgers()
            ->latest('id')
            ->paginate(30);

        $consistency = $wallet->verifyConsistency($creator);
        $liabilityConsistency = $wallet->verifyLiabilityConsistency($creator);
        $pendingPayouts = (string) ($creator->payoutRequests()
            ->whereIn('status', ['requested', 'approved'])
            ->sum('amount') ?? '0');

        return response()->json([
            'balance' => $consistency['ledger_balance'],
            'liability_balance' => $liabilityConsistency['ledger_liability'],
            'pending_payout_total' => bcadd($pendingPayouts, '0', 2),
            'consistency' => $consistency,
            'liability_consistency' => $liabilityConsistency,
            'ledgers' => $ledgers,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function analytics(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $days = (int) $request->query('days', 7);
        $days = $days === 30 ? 30 : 7;

        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $end = Carbon::now($tz)->endOfDay();
        $start = Carbon::now($tz)->subDays($days - 1)->startOfDay();

        $paid = $creator->donations()
            ->where('status', 'paid')
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($legacy) use ($start, $end): void {
                        $legacy->whereNull('paid_at')->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->get(['net_amount', 'paid_at', 'created_at']);

        $grouped = [];
        foreach ($paid as $donation) {
            $ts = $donation->paid_at ?? $donation->created_at;
            if (! $ts) {
                continue;
            }
            $key = $ts->copy()->setTimezone($tz)->format('Y-m-d');
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['net' => '0.00', 'count' => 0];
            }
            $grouped[$key]['net'] = bcadd($grouped[$key]['net'], (string) $donation->net_amount, 2);
            $grouped[$key]['count']++;
        }

        $series = [];
        $totalNet = '0.00';
        $totalCount = 0;
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $net = $grouped[$key]['net'] ?? '0.00';
            $count = $grouped[$key]['count'] ?? 0;
            $totalNet = bcadd($totalNet, $net, 2);
            $totalCount += $count;
            $series[] = [
                'date' => $key,
                'label' => $day->format('d/m'),
                'net_amount' => (float) $net,
                'count' => $count,
            ];
        }

        return response()->json([
            'days' => $days,
            'total_net' => $totalNet,
            'total_count' => $totalCount,
            'series' => $series,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function payouts(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);

        return response()->json([
            'data' => $creator->payoutRequests()->latest('id')->paginate(20),
            'banks' => config('donation.banks', []),
            'min_payout' => (int) config('donation.min_payout', 50_000),
            'payout_admin_fee' => (string) config('donation.payout_admin_fee', '2500.00'),
        ]);
    }

    public function requestPayout(StorePayoutRequest $request, PayoutService $payouts): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey !== null && trim($idempotencyKey) !== '') {
            $idempotencyKey = trim($idempotencyKey);
            abort_unless(preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $idempotencyKey) === 1, 422, 'Format Idempotency-Key tidak valid.');
        } else {
            $idempotencyKey = null;
        }

        try {
            $payout = $payouts->request($creator, $request->validated(), $idempotencyKey);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        try {
            Mail::to($request->user()->email)->send(new PayoutNotificationMail($payout));
        } catch (\Throwable $e) {
            Log::warning('mail.payout_failed', ['payout_id' => $payout->id, 'error' => $e->getMessage()]);
        }

        $isAuto = $payout->status->value === 'paid';

        return response()->json([
            'message' => $isAuto
                ? 'Penarikan otomatis berhasil diproses tanpa menunggu konfirmasi admin.'
                : 'Pengajuan payout berhasil dibuat.',
            'payout' => $payout,
        ], 201);
    }

    public function skip(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $targetPublicId = $request->input('queue_id');

        $query = $creator->overlayQueues()->whereIn('state', ['playing', 'queued']);
        if (is_string($targetPublicId) && $targetPublicId !== '') {
            $item = $query->where('public_id', $targetPublicId)->first();
        } else {
            $item = $query
                ->orderByRaw("CASE WHEN state = 'playing' THEN 0 ELSE 1 END")
                ->orderByDesc('priority')
                ->oldest('id')
                ->first();
        }

        if ($item) {
            $item->update(['state' => 'skipped']);
            Cache::forget("overlay_active_lock_{$creator->id}");
            OverlayControlSkip::dispatch((string) $creator->overlay_token, (string) $item->public_id);
            OverlayControlEvent::dispatch((string) $creator->overlay_token, 'skip', ['id' => (string) $item->public_id]);
        }

        return response()->json(['message' => 'Alert dilewati.', 'skipped_id' => $item?->public_id]);
    }

    public function overlayQueue(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $items = $creator->overlayQueues()
            ->whereHas('donation', fn ($q) => $q->where('status', 'paid'))
            ->with(['donation.creator', 'donation.mediaAsset'])
            ->whereIn('state', ['playing', 'queued'])
            ->orderByRaw("CASE WHEN state = 'playing' THEN 0 ELSE 1 END")
            ->orderBy('is_held')
            ->orderByDesc('priority')
            ->oldest('id')
            ->limit(50)
            ->get()
            ->map(fn ($q): array => [
                'id' => $q->public_id,
                'donation_id' => $q->donation_id,
                'state' => $q->state->value,
                'priority' => (int) $q->priority,
                'is_held' => (bool) $q->is_held,
                'name' => $q->donation->donor_name,
                'amount' => (int) ($q->donation->requested_amount > 0 ? $q->donation->requested_amount : $q->donation->gross_amount),
                'message' => (string) $q->donation->message,
                'media_type' => $q->donation->media_type ?: 'text',
                'provider' => $q->donation->video_provider,
                'created_at' => $q->created_at?->toIso8601String(),
            ]);

        $history = $creator->overlayQueues()
            ->whereHas('donation', fn ($q) => $q->where('status', 'paid'))
            ->with(['donation'])
            ->whereIn('state', ['played', 'skipped'])
            ->latest('updated_at')
            ->limit(20)
            ->get()
            ->map(fn ($q): array => [
                'id' => $q->public_id,
                'donation_id' => $q->donation_id,
                'state' => $q->state->value,
                'name' => $q->donation->donor_name,
                'amount' => (int) ($q->donation->requested_amount > 0 ? $q->donation->requested_amount : $q->donation->gross_amount),
                'media_type' => $q->donation->media_type ?: 'text',
                'played_at' => $q->played_at?->toIso8601String(),
                'updated_at' => $q->updated_at?->toIso8601String(),
            ]);

        $ttsService = app(TextToSpeechService::class);
        $ttsSettings = $creator->ttsSettings();

        return response()->json([
            'control_state' => $creator->alertControlState(),
            'tts_settings' => $ttsSettings,
            'tts_providers' => $ttsService->providerStatus(),
            'tts_summary' => $ttsService->activeProviderSummary((string) ($ttsSettings['provider'] ?? 'auto')),
            'playing' => $items->firstWhere('state', 'playing'),
            'queue' => $items->where('state', 'queued')->values(),
            'history' => $history->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function dashboardOverlayControl(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $data = $request->validate([
            'action' => ['required', 'string', 'in:pause,resume,skip,mute,unmute,stop'],
        ]);
        $action = (string) $data['action'];

        $command = [
            'command_id' => (string) Str::uuid(),
            'action' => $action,
            'issued_at' => now()->toIso8601String(),
        ];
        Cache::put("overlay_cmd_{$creator->id}", $command, now()->addMinutes(5));

        $state = $creator->alertControlState();
        $skippedPublicId = null;
        if ($action === 'pause') {
            $state['paused'] = true;
            $creator->alert_control_state = $state;
            $creator->save();
        } elseif ($action === 'resume') {
            $state['paused'] = false;
            $state['stopped'] = false;
            $creator->alert_control_state = $state;
            $creator->save();
        } elseif ($action === 'mute') {
            $state['muted'] = true;
            $creator->alert_control_state = $state;
            $creator->save();
        } elseif ($action === 'unmute') {
            $state['muted'] = false;
            $creator->alert_control_state = $state;
            $creator->save();
        } elseif ($action === 'stop') {
            $state['stopped'] = true;
            $creator->alert_control_state = $state;
            $creator->save();
            Cache::forget("overlay_active_lock_{$creator->id}");
        } elseif ($action === 'skip') {
            Cache::forget("overlay_active_lock_{$creator->id}");
            $active = $creator->overlayQueues()
                ->where('state', 'playing')
                ->oldest('id')
                ->first();
            if ($active !== null) {
                $active->update(['state' => 'skipped']);
                $skippedPublicId = (string) $active->public_id;
                OverlayControlSkip::dispatch((string) $creator->overlay_token, $skippedPublicId);
            }
        }

        OverlayControlEvent::dispatch((string) $creator->overlay_token, $action, array_filter([
            'id' => $skippedPublicId,
            'control_state' => $creator->alertControlState(),
            'control' => $command,
        ], fn ($value): bool => $value !== null));

        return response()->json([
            'message' => match ($action) {
                'pause' => 'Overlay dijeda.',
                'resume' => 'Overlay dilanjutkan.',
                'skip' => 'Alert aktif dilewati.',
                'mute' => 'Audio overlay dibisukan.',
                'unmute' => 'Audio overlay diaktifkan.',
                'stop' => 'Overlay dihentikan.',
            },
            'control' => $command,
            'control_state' => $creator->alertControlState(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function updateControlState(Request $request, string $action): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $state = $creator->alertControlState();

        switch ($action) {
            case 'pause':
                $state['paused'] = true;
                $message = 'Pemutaran alert dijeda.';
                break;
            case 'resume':
                $state['paused'] = false;
                $state['stopped'] = false;
                $message = 'Pemutaran alert dilanjutkan.';
                break;
            case 'stop':
                $state['stopped'] = true;
                $state['paused'] = false;
                $message = 'Alert yang berjalan dihentikan.';
                break;
            case 'mute':
                $state['muted'] = true;
                $message = 'Suara alert dibisukan.';
                break;
            case 'unmute':
                $state['muted'] = false;
                $message = 'Suara alert diaktifkan.';
                break;
            default:
                abort(404);
        }

        $creator->forceFill(['alert_control_state' => $state])->save();
        OverlayControlEvent::dispatch((string) $creator->overlay_token, $action, ['control_state' => $state]);

        return response()->json([
            'message' => $message,
            'control_state' => $state,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function clearOverlayQueue(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $count = $creator->overlayQueues()
            ->whereIn('state', ['queued', 'playing'])
            ->update(['state' => 'skipped']);

        OverlayControlEvent::dispatch((string) $creator->overlay_token, 'clear_queue', ['cleared_count' => $count]);

        return response()->json([
            'message' => "Antrean alert dikosongkan ({$count} alert dilewati). Riwayat donasi tetap aman.",
            'cleared_count' => $count,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function replayLast(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $donation = $creator->donations()->where('status', 'paid')->latest('id')->first();
        abort_unless($donation !== null, 404, 'Belum ada donasi berhasil untuk diputar ulang.');

        return $this->replay($request, (int) $donation->id);
    }

    public function setQueuePriority(Request $request, string $publicId): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $data = $request->validate(['priority' => ['required', 'integer', 'min:0', 'max:100']]);
        $item = $creator->overlayQueues()->where('public_id', $publicId)->firstOrFail();
        $item->update(['priority' => (int) $data['priority']]);
        OverlayControlEvent::dispatch((string) $creator->overlay_token, 'queue_updated');

        return response()->json(['message' => 'Prioritas antrean diperbarui.', 'priority' => (int) $item->priority]);
    }

    public function toggleQueueHold(Request $request, string $publicId): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $item = $creator->overlayQueues()->where('public_id', $publicId)->firstOrFail();
        $held = $request->has('is_held') ? $request->boolean('is_held') : ! $item->is_held;
        $item->update(['is_held' => $held]);
        OverlayControlEvent::dispatch((string) $creator->overlay_token, 'queue_updated');

        return response()->json([
            'message' => $held ? 'Alert ditunda dari antrean aktif.' : 'Alert dikembalikan ke antrean aktif.',
            'is_held' => $held,
        ]);
    }

    public function removeFromQueue(Request $request, string $publicId): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $item = $creator->overlayQueues()->where('public_id', $publicId)->firstOrFail();
        $item->update(['state' => 'skipped']);
        OverlayControlSkip::dispatch((string) $creator->overlay_token, (string) $item->public_id);
        OverlayControlEvent::dispatch((string) $creator->overlay_token, 'skip', ['id' => (string) $item->public_id]);

        return response()->json(['message' => 'Alert dihapus dari antrean tanpa menghapus transaksi.']);
    }

    public function updateAlertPreferences(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $data = $request->validate([
            'tts_enabled' => ['sometimes', 'boolean'],
            'tts_settings' => ['sometimes', 'array'],
            'tts_settings.provider' => ['sometimes', 'in:auto,google_cloud,azure,elevenlabs,google_translate,browser'],
            'tts_settings.voice_gender' => ['sometimes', 'in:female,male'],
            'tts_settings.language' => ['sometimes', 'string', 'max:16'],
            'tts_settings.rate' => ['sometimes', 'numeric', 'min:0.5', 'max:2.0'],
            'tts_settings.pitch' => ['sometimes', 'numeric', 'min:-10', 'max:10'],
            'tts_settings.volume' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'tts_settings.max_length' => ['sometimes', 'integer', 'min:20', 'max:500'],
            'tts_settings.play_order' => ['sometimes', 'in:tts_first,media_first'],
            'control_state' => ['sometimes', 'array'],
            'control_state.autoplay' => ['sometimes', 'boolean'],
            'control_state.video_enabled' => ['sometimes', 'boolean'],
            'control_state.audio_enabled' => ['sometimes', 'boolean'],
            'control_state.image_enabled' => ['sometimes', 'boolean'],
            'control_state.social_enabled' => ['sometimes', 'boolean'],
            'control_state.max_media_duration' => ['sometimes', 'integer', 'min:5', 'max:1800'],
            'control_state.show_without_message' => ['sometimes', 'boolean'],
            'control_state.show_with_message' => ['sometimes', 'boolean'],
            'control_state.filter_min_amount' => ['sometimes', 'integer', 'min:0', 'max:10000000'],
            'control_state.filter_max_amount' => ['sometimes', 'integer', 'min:1000', 'max:10000000'],
            'control_state.filter_media_types' => ['sometimes', 'array'],
            'control_state.filter_media_types.*' => ['string', 'in:text,video_link,music,voice_note,audio,image,video_upload,link'],
        ]);

        if (array_key_exists('tts_enabled', $data)) {
            $creator->tts_enabled = (bool) $data['tts_enabled'];
        }
        if (isset($data['tts_settings'])) {
            $creator->tts_settings = array_replace($creator->ttsSettings(), $data['tts_settings']);
        }
        if (isset($data['control_state'])) {
            $creator->alert_control_state = array_replace($creator->alertControlState(), $data['control_state']);
        }
        $creator->save();

        OverlayControlEvent::dispatch((string) $creator->overlay_token, 'preferences_updated', [
            'control_state' => $creator->alertControlState(),
            'tts_settings' => $creator->ttsSettings(),
        ]);

        return response()->json([
            'message' => 'Pengaturan Control Center & TTS berhasil disimpan.',
            'tts_enabled' => (bool) $creator->tts_enabled,
            'tts_settings' => $creator->ttsSettings(),
            'control_state' => $creator->alertControlState(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function previewTts(Request $request, TextToSpeechService $tts)
    {
        $creator = $this->requireCreator($request);
        $settings = $creator->ttsSettings();
        foreach (['provider', 'voice_gender', 'language'] as $k) {
            if ($request->filled($k)) {
                $settings[$k] = (string) $request->query($k);
            }
        }
        if ($request->filled('rate')) {
            $settings['rate'] = max(0.5, min(2.0, (float) $request->query('rate')));
        }
        $sample = (string) $request->query('text', 'Semangat terus untuk kontennya! Saya kirim donasi sebesar sepuluh ribu rupiah. Semoga sukses selalu!');
        $result = $tts->synthesize($sample, $settings);
        if ($result === null || ! is_string($result['audio']) || $result['audio'] === '') {
            return response()->json(['message' => 'Preview suara server tidak tersedia. Sistem akan memakai fallback browser lokal.'], 503);
        }

        return response($result['audio'], 200)
            ->header('Content-Type', $result['content_type'])
            ->header('X-TTS-Provider', $result['provider'])
            ->header('X-TTS-Is-Neural', ($result['is_neural'] ?? false) ? '1' : '0')
            ->header('Cache-Control', 'no-store, private');
    }

    public function testOverlayTts(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $settings = $creator->overlaySettings();
        abort_unless($settings['enabled'], 409, 'Aktifkan overlay sebelum mengirim test TTS.');

        $alert = [
            'id' => 'test-tts-'.(string) Str::uuid(),
            'name' => 'Penguji Suara',
            'amount' => 10000,
            'message' => 'Semangat terus untuk kontennya! Semoga sukses selalu!',
            'tts' => true,
            'media_type' => 'text',
            'is_test' => true,
        ];
        Cache::put('overlay:test-alert:'.hash('sha256', (string) $creator->overlay_token), $alert, now()->addSeconds(30));
        OverlayTestAlert::dispatch((string) $creator->overlay_token, $alert);

        return response()->json(['message' => 'Test TTS dikirim ke overlay.'], 202);
    }

    public function testOverlayMedia(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $settings = $creator->overlaySettings();
        abort_unless($settings['enabled'], 409, 'Aktifkan overlay sebelum mengirim test media.');

        $alert = [
            'id' => 'test-media-'.(string) Str::uuid(),
            'name' => 'Penguji Media',
            'amount' => 15000,
            'message' => 'Ini adalah uji coba tampilan mediashare di overlay!',
            'tts' => false,
            'media_type' => 'video_link',
            'play_duration' => 15,
            'video_start_seconds' => 0,
            'media' => [
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
                'provider' => 'youtube',
                'start_seconds' => 0,
            ],
            'is_test' => true,
        ];
        Cache::put('overlay:test-alert:'.hash('sha256', (string) $creator->overlay_token), $alert, now()->addSeconds(30));
        OverlayTestAlert::dispatch((string) $creator->overlay_token, $alert);

        return response()->json(['message' => 'Test media dikirim ke overlay.'], 202);
    }

    public function overlaySettings(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);

        return response()->json([
            'settings' => $creator->overlaySettings(),
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
            'overlay_mediashare_url' => url("/overlay/{$creator->overlay_token}/mediashare"),
            'overlay_music_url' => url("/overlay/{$creator->overlay_token}/music"),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function updateOverlaySettings(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $minGlobal = (int) config('donation.min_amount_global', 100);
        $maxGlobal = (int) config('donation.max_amount_global', 1_000_000_000_000);

        $settings = $request->validate([
            'enabled' => ['required', 'boolean'],
            'alert_duration' => ['required', 'integer', 'min:5', 'max:60'],
            'minimum_amount' => ['required', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'position' => ['required', 'in:top-left,top-center,top-right,center-left,center,center-right,bottom-left,bottom-center,bottom-right'],
            'font_family' => ['sometimes', 'in:sans,serif,mono'],
            'text_size' => ['required', 'integer', 'min:16', 'max:48'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'theme' => ['required', 'in:metallic,minimal'],
            'show_name' => ['required', 'boolean'],
            'show_amount' => ['required', 'boolean'],
            'show_message' => ['required', 'boolean'],
            'sound_enabled' => ['required', 'boolean'],
            'animation' => ['required', 'in:slide,fade,bounce,none'],
            'volume' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        $settings = array_replace($creator->overlaySettings(), $settings);

        $creator->forceFill(['overlay_settings' => $settings])->save();

        return response()->json([
            'message' => 'Pengaturan overlay berhasil disimpan.',
            'settings' => $creator->fresh()->overlaySettings(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function testOverlayAlert(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $settings = $creator->overlaySettings();
        abort_unless($settings['enabled'], 409, 'Aktifkan overlay sebelum mengirim test alert.');

        $amount = max(25_000, (int) $settings['minimum_amount']);
        $alert = [
            'id' => 'test-'.(string) Str::uuid(),
            'name' => 'Donatur Contoh',
            'amount' => $amount,
            'message' => 'Ini adalah test alert. Tidak ada transaksi atau saldo yang dibuat.',
            'tts' => (bool) $creator->tts_enabled,
            'media_type' => 'text',
            'is_test' => true,
        ];
        $cacheKey = 'overlay:test-alert:'.hash('sha256', (string) $creator->overlay_token);

        Cache::put($cacheKey, $alert, now()->addSeconds(30));
        OverlayTestAlert::dispatch((string) $creator->overlay_token, $alert);

        return response()->json(['message' => 'Test alert dikirim.'], 202)
            ->header('Cache-Control', 'no-store, private');
    }

    public function replay(Request $request, int $id): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $donation = $creator->donations()->where('status', 'paid')->findOrFail($id);

        $queue = $donation->overlayQueue()->updateOrCreate(
            ['donation_id' => $donation->id],
            ['creator_id' => $creator->id, 'state' => 'queued', 'played_at' => null],
        );
        $queue->forceFill(['public_id' => (string) Str::uuid()])->save();
        DonationAlertDispatched::dispatch($donation);

        return response()->json(['message' => 'OK']);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $creator->overlay_token = bin2hex(random_bytes(32));
        $creator->save();

        return response()->json([
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
            'overlay_mediashare_url' => url("/overlay/{$creator->overlay_token}/mediashare"),
            'overlay_music_url' => url("/overlay/{$creator->overlay_token}/music"),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $creator = $user->creator;

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:60'],
        ];
        if ($creator) {
            $rules['display_name'] = ['required', 'string', 'min:2', 'max:60'];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($user, $creator, $data): void {
            $user->update(['name' => trim($data['name'])]);
            if ($creator && isset($data['display_name'])) {
                $creator->update(['display_name' => trim($data['display_name'])]);
            }
        });

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => [
                'id' => $user->id,
                'name' => $user->fresh()->name,
                'email' => $user->email,
                'is_admin' => (bool) $user->is_admin,
            ],
            'creator' => $creator ? $this->formatCreator($creator->fresh()) : null,
        ]);
    }

    public function updateAvatar(Request $request, CloudinaryService $cloudinary): JsonResponse
    {
        $user = $request->user();
        $creator = $user->creator;

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $diskName = (string) config('filesystems.avatar_disk', 'public');
        $disk = Storage::disk($diskName);
        $oldUserPath = $user->profile_photo_path;
        $oldCreatorPath = $creator?->avatar_path;

        if ($cloudinary->hasAnyConfig()) {
            if (! $cloudinary->isConfigured()) {
                Log::error('avatar.cloudinary_incomplete_config', [
                    'user_id' => $user->id,
                ]);

                return response()->json([
                    'message' => 'Konfigurasi Cloudinary tidak valid atau belum lengkap. Periksa CLOUDINARY_URL di environment server.',
                ], 502);
            }

            try {
                $uploaded = $cloudinary->uploadImage(
                    $request->file('avatar'),
                    (string) config('cloudinary.avatar_folder', 'tippingu/avatars'),
                );
                $newPath = $uploaded['secure_url'];
            } catch (\Throwable $e) {
                Log::error('avatar.cloudinary_upload_failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Gagal mengunggah foto profil ke Cloudinary. Pastikan kredensial Cloudinary valid.',
                ], 502);
            }
        } else {
            $newPath = $request->file('avatar')->store('avatars', $diskName);
            if (! is_string($newPath) || $newPath === '' || ! $disk->exists($newPath)) {
                return response()->json([
                    'message' => 'Gagal menyimpan file foto profil ke storage server.',
                ], 500);
            }
        }

        DB::transaction(function () use ($user, $creator, $newPath): void {
            $user->forceFill(['profile_photo_path' => $newPath])->save();
            if ($creator !== null) {
                $creator->update(['avatar_path' => $newPath]);
            }
        });

        foreach (array_unique(array_filter([$oldUserPath, $oldCreatorPath])) as $oldPath) {
            if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath) {
                try {
                    if (str_starts_with($oldPath, 'http://') || str_starts_with($oldPath, 'https://')) {
                        if (str_contains($oldPath, 'res.cloudinary.com')) {
                            $cloudinary->deleteByUrl($oldPath);
                        }
                    } else {
                        $disk->delete($oldPath);
                    }
                } catch (\Throwable) {
                    // Ignore cleanup failure
                }
            }
        }

        $freshUser = $user->fresh();
        $freshCreator = $creator?->fresh();

        return response()->json([
            'message' => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $freshUser->profile_photo_url,
            'user' => [
                'id' => $freshUser->id,
                'name' => $freshUser->name,
                'email' => $freshUser->email,
                'profile_photo_url' => $freshUser->profile_photo_url,
                'is_admin' => (bool) $freshUser->is_admin,
            ],
            'creator' => $freshCreator ? $this->formatCreator($freshCreator) : null,
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $minGlobal = (int) config('donation.min_amount_global', 100);
        $maxGlobal = (int) config('donation.max_amount_global', 1_000_000_000_000);
        $allowedBanks = implode(',', array_keys(config('donation.banks', [])));

        $data = $request->validate([
            'min_amount' => ['required', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'mediashare_enabled' => ['sometimes', 'boolean'],
            'mediashare_rate_per_second' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'mediashare_min_amount' => ['sometimes', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'mediashare_max_duration_seconds' => ['sometimes', 'integer', 'min:10', 'max:1800'],
            'music_enabled' => ['sometimes', 'boolean'],
            'music_price' => ['sometimes', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'music_max_duration_seconds' => ['sometimes', 'integer', 'min:30', 'max:1200'],
            'max_message_length' => ['required', 'integer', 'min:20', 'max:500'],
            'tts_enabled' => ['required', 'boolean'],
            'fee_bearer' => ['required', 'in:creator,donor'],
            'default_bank_code' => ['sometimes', 'nullable', 'string', "in:{$allowedBanks}"],
            'default_account_number' => ['sometimes', 'nullable', 'string', 'regex:/^\d{8,20}$/'],
            'default_account_holder' => ['sometimes', 'nullable', 'string', 'min:3', 'max:100'],
            'auto_payout_enabled' => ['sometimes', 'boolean'],
        ]);

        $update = [
            'min_amount' => $data['min_amount'],
            'max_message_length' => $data['max_message_length'],
            'tts_enabled' => (bool) $data['tts_enabled'],
            'fee_bearer' => $data['fee_bearer'],
        ];

        if (array_key_exists('mediashare_enabled', $data)) {
            $update['mediashare_enabled'] = (bool) $data['mediashare_enabled'];
        }
        if (array_key_exists('mediashare_rate_per_second', $data)) {
            $update['mediashare_rate_per_second'] = (int) $data['mediashare_rate_per_second'];
        }
        if (array_key_exists('mediashare_min_amount', $data)) {
            $update['mediashare_min_amount'] = (int) $data['mediashare_min_amount'];
        }
        if (array_key_exists('mediashare_max_duration_seconds', $data)) {
            $update['mediashare_max_duration_seconds'] = (int) $data['mediashare_max_duration_seconds'];
        }
        if (array_key_exists('music_enabled', $data)) {
            $update['music_enabled'] = (bool) $data['music_enabled'];
        }
        if (array_key_exists('music_price', $data)) {
            $update['music_price'] = (int) $data['music_price'];
        }
        if (array_key_exists('music_max_duration_seconds', $data)) {
            $update['music_max_duration_seconds'] = (int) $data['music_max_duration_seconds'];
        }
        if (array_key_exists('default_bank_code', $data)) {
            $update['default_bank_code'] = $data['default_bank_code'] ?: null;
        }
        if (array_key_exists('default_account_number', $data)) {
            $update['default_account_number'] = $data['default_account_number'] ?: null;
        }
        if (array_key_exists('default_account_holder', $data)) {
            $update['default_account_holder'] = $data['default_account_holder'] ? trim(strip_tags((string) $data['default_account_holder'])) : null;
        }
        if (array_key_exists('auto_payout_enabled', $data)) {
            $update['auto_payout_enabled'] = (bool) $data['auto_payout_enabled'];
        }

        $creator->update($update);

        return response()->json([
            'message' => 'Pengaturan halaman donasi berhasil disimpan.',
            'creator' => $this->formatCreator($creator->fresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
            ], 422);
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        // Revoke other tokens while keeping current session token valid
        $currentId = $user->currentAccessToken()?->id;
        $user->tokens()
            ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
            ->delete();

        return response()->json([
            'message' => 'Password berhasil diperbarui. Sesi perangkat lain telah dikeluarkan.',
        ]);
    }

    private function issueToken(User $user): string
    {
        $abilities = ['creator:read', 'creator:overlay', 'creator:payout'];
        if ($user->is_admin) {
            $abilities[] = 'admin:payout';
        }

        $ttlHours = max(1, (int) config('donation.token_ttl_hours', 24));

        return $user->createToken('dashboard', $abilities, now()->addHours($ttlHours))->plainTextToken;
    }

    private function requireCreator(Request $request): Creator
    {
        $creator = $request->user()?->creator;
        abort_unless($creator !== null, 403, 'Akun ini belum memiliki profil kreator.');

        return $creator;
    }

    private function formatCreator(Creator $creator): array
    {
        return [
            'id' => $creator->id,
            'username' => $creator->username,
            'display_name' => $creator->display_name,
            'avatar_url' => $creator->avatar_url,
            'min_amount' => (int) $creator->min_amount,
            'mediashare_enabled' => (bool) ($creator->mediashare_enabled ?? true),
            'mediashare_rate_per_second' => (int) ($creator->mediashare_rate_per_second ?? 56),
            'mediashare_min_amount' => (int) ($creator->mediashare_min_amount ?? 10000),
            'mediashare_max_duration_seconds' => (int) ($creator->mediashare_max_duration_seconds ?? 180),
            'music_enabled' => (bool) ($creator->music_enabled ?? true),
            'music_price' => (int) ($creator->music_price ?? 20000),
            'music_max_duration_seconds' => (int) ($creator->music_max_duration_seconds ?? 360),
            'max_message_length' => (int) $creator->max_message_length,
            'tts_enabled' => (bool) $creator->tts_enabled,
            'fee_bearer' => $creator->fee_bearer?->value ?? 'creator',
            'default_bank_code' => $creator->default_bank_code,
            'default_account_number' => $creator->default_account_number,
            'default_account_holder' => $creator->default_account_holder,
            'auto_payout_enabled' => (bool) ($creator->auto_payout_enabled ?? true),
            'donate_url' => url("/u/{$creator->username}"),
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
            'overlay_mediashare_url' => url("/overlay/{$creator->overlay_token}/mediashare"),
            'overlay_music_url' => url("/overlay/{$creator->overlay_token}/music"),
        ];
    }
}
