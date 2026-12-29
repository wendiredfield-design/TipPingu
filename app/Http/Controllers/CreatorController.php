<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlSkip;
use App\Http\Requests\StorePayoutRequest;
use App\Models\Creator;
use App\Models\User;
use App\Rules\TurnstileRule;
use App\Services\Payout\PayoutService;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:creators,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'register')],
        ]);

        [$user, $creator] = DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $creator = $user->creator()->create([
                'username' => $data['username'],
                'display_name' => trim($data['name']),
            ]);

            return [$user, $creator->fresh()];
        });

        $token = $this->issueToken($user);

        return response()->json([
            'token' => $token,
            'expires_in_hours' => (int) config('donation.token_ttl_hours', 24),
            'creator' => $this->formatCreator($creator),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'cf-turnstile-response' => [new TurnstileRule($request->ip(), 'login')],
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
            RateLimiter::hit($throttleKey, 60);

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

        return response()->json([
            'message' => 'Pengajuan payout berhasil dibuat.',
            'payout' => $payout,
        ], 201);
    }

    public function skip(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $item = $creator->overlayQueues()
            ->whereIn('state', ['playing', 'queued'])
            ->orderByRaw("CASE WHEN state = 'playing' THEN 0 ELSE 1 END")
            ->oldest('id')
            ->first();

        if ($item) {
            $item->update(['state' => 'skipped']);
            OverlayControlSkip::dispatch($creator->overlay_token, (int) $item->donation_id);
        }

        return response()->json(['message' => 'OK']);
    }

    public function replay(Request $request, int $id): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $donation = $creator->donations()->where('status', 'paid')->findOrFail($id);

        $donation->overlayQueue()->updateOrCreate(
            ['donation_id' => $donation->id],
            ['creator_id' => $creator->id, 'state' => 'queued', 'played_at' => null],
        );
        DonationAlertDispatched::dispatch($donation);

        return response()->json(['message' => 'OK']);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $creator->forceFill(['overlay_token' => (string) Str::uuid()])->save();

        return response()->json([
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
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

    public function updateSettings(Request $request): JsonResponse
    {
        $creator = $this->requireCreator($request);
        $minGlobal = (int) config('donation.min_amount_global', 1000);
        $maxGlobal = (int) config('donation.max_amount_global', 10_000_000);

        $data = $request->validate([
            'min_amount' => ['required', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'max_message_length' => ['required', 'integer', 'min:20', 'max:500'],
            'tts_enabled' => ['required', 'boolean'],
            'fee_bearer' => ['required', 'in:creator,donor'],
            'overlay_enabled' => ['sometimes', 'boolean'],
            'video_share_enabled' => ['sometimes', 'boolean'],
            'music_share_enabled' => ['sometimes', 'boolean'],
            'video_min_amount' => ['sometimes', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'music_min_amount' => ['sometimes', 'integer', "min:{$minGlobal}", "max:{$maxGlobal}"],
            'video_volume' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'music_volume' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'media_rate_amount' => ['sometimes', 'integer', 'min:1', "max:{$maxGlobal}"],
            'media_rate_seconds' => ['sometimes', 'integer', 'min:1', 'max:180'],
            'media_min_seconds' => ['sometimes', 'integer', 'min:10', 'max:180'],
            'media_max_seconds' => ['sometimes', 'integer', 'min:10', 'max:180'],
            'media_blacklist_terms' => ['sometimes', 'array', 'max:100'],
            'media_blacklist_terms.*' => ['string', 'min:1', 'max:80'],
            'media_blacklist_video_ids' => ['sometimes', 'array', 'max:500'],
            'media_blacklist_video_ids.*' => ['string', 'regex:/^[A-Za-z0-9_-]{11}$/'],
        ]);

        $mediaMinSeconds = (int) ($data['media_min_seconds'] ?? $creator->media_min_seconds);
        $mediaMaxSeconds = (int) ($data['media_max_seconds'] ?? $creator->media_max_seconds);
        if ($mediaMinSeconds > $mediaMaxSeconds) {
            abort(422, 'Durasi minimum media tidak boleh melebihi durasi maksimum.');
        }

        $mediaSettings = array_intersect_key($data, array_flip([
            'overlay_enabled',
            'video_share_enabled',
            'music_share_enabled',
            'video_min_amount',
            'music_min_amount',
            'video_volume',
            'music_volume',
            'media_rate_amount',
            'media_rate_seconds',
            'media_min_seconds',
            'media_max_seconds',
            'media_blacklist_terms',
            'media_blacklist_video_ids',
        ]));
        foreach (['media_blacklist_terms', 'media_blacklist_video_ids'] as $field) {
            if (array_key_exists($field, $mediaSettings)) {
                $values = array_map(
                    static fn (string $value): string => trim($value),
                    $mediaSettings[$field],
                );
                $mediaSettings[$field] = array_values(array_unique(array_filter(
                    $values,
                    static fn (string $value): bool => $value !== '',
                )));
            }
        }

        $creator->update($mediaSettings + [
            'min_amount' => $data['min_amount'],
            'max_message_length' => $data['max_message_length'],
            'tts_enabled' => (bool) $data['tts_enabled'],
            'fee_bearer' => $data['fee_bearer'],
        ]);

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
            'min_amount' => (int) $creator->min_amount,
            'max_message_length' => (int) $creator->max_message_length,
            'tts_enabled' => (bool) $creator->tts_enabled,
            'overlay_enabled' => (bool) $creator->overlay_enabled,
            'video_share_enabled' => (bool) $creator->video_share_enabled,
            'music_share_enabled' => (bool) $creator->music_share_enabled,
            'video_min_amount' => (int) $creator->video_min_amount,
            'music_min_amount' => (int) $creator->music_min_amount,
            'video_volume' => (int) $creator->video_volume,
            'music_volume' => (int) $creator->music_volume,
            'media_rate_amount' => (int) $creator->media_rate_amount,
            'media_rate_seconds' => (int) $creator->media_rate_seconds,
            'media_min_seconds' => (int) $creator->media_min_seconds,
            'media_max_seconds' => (int) $creator->media_max_seconds,
            'media_blacklist_terms' => $creator->media_blacklist_terms ?? [],
            'media_blacklist_video_ids' => $creator->media_blacklist_video_ids ?? [],
            'fee_bearer' => $creator->fee_bearer?->value ?? 'creator',
            'donate_url' => url("/u/{$creator->username}"),
            'overlay_url' => url("/overlay/{$creator->overlay_token}"),
        ];
    }
}
