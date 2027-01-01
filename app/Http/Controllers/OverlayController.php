<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Services\Tts\TextToSpeechService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class OverlayController
{
    public function health(string $token): JsonResponse
    {
        $this->creator($token);

        return response()->json(['status' => 'ok'])
            ->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, string $token, string $channel = 'alert'): Response
    {
        $creator = $this->creator($token);
        $safeChannel = in_array($channel, ['alert', 'mediashare', 'music'], true) ? $channel : 'alert';

        return response()
            ->view('overlay', [
                'creator' => $creator,
                'settings' => $creator->overlaySettings(),
                'preview' => $request->boolean('preview'),
                'channel' => $safeChannel,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function showMediashare(Request $request, string $token): Response
    {
        return $this->show($request, $token, 'mediashare');
    }

    public function showMusic(Request $request, string $token): Response
    {
        return $this->show($request, $token, 'music');
    }

    public function pending(Request $request, string $token): JsonResponse
    {
        $creator = $this->creator($token);
        $settings = $creator->overlaySettings();
        $controlState = $creator->alertControlState();
        $ttsSettings = $creator->ttsSettings();
        $channel = $request->query('channel');
        $items = collect();

        $activeLockKey = "overlay_active_lock_{$creator->id}";
        $activeLock = Cache::get($activeLockKey);
        $lockedDonationId = null;

        if (is_array($activeLock) && isset($activeLock['donation_id'], $activeLock['expires_at'])) {
            $expiresAt = Carbon::parse((string) $activeLock['expires_at']);
            if ($expiresAt->isFuture()) {
                $lockedDonationId = (int) $activeLock['donation_id'];
            } else {
                Cache::forget($activeLockKey);
            }
        }

        if ($settings['enabled']) {
            $queueQuery = $creator->overlayQueues()
                ->whereIn('state', ['queued', 'playing'])
                ->where('is_held', false)
                ->whereHas('donation', function ($query) use ($settings, $controlState, $channel) {
                    $query
                        ->where('status', 'paid')
                        ->where(fn ($amountQuery) => $amountQuery
                            ->where('requested_amount', '>=', $settings['minimum_amount'])
                            ->orWhere(fn ($legacyAmountQuery) => $legacyAmountQuery
                                ->where('requested_amount', '<=', 0)
                                ->where('gross_amount', '>=', $settings['minimum_amount'])));

                    if ($channel === 'alert') {
                        $query->where(fn ($mediaQuery) => $mediaQuery
                            ->whereNull('media_type')
                            ->orWhere('media_type', 'text'));
                    } elseif ($channel === 'mediashare') {
                        $query->whereIn('media_type', ['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link']);
                    } elseif ($channel === 'music') {
                        $query->where('media_type', 'music');
                    }

                    if (! ($controlState['show_without_message'] ?? true)) {
                        $query->whereNotNull('message')->where('message', '!=', '');
                    }
                    if (! ($controlState['show_with_message'] ?? true)) {
                        $query->where(fn ($msgQ) => $msgQ->whereNull('message')->orWhere('message', ''));
                    }
                })
                ->whereHas('donation.creator')
                ->with(['donation.creator', 'donation.mediaAsset', 'donation.overlayQueue'])
                ->orderByRaw("CASE WHEN state = 'playing' THEN 0 ELSE 1 END")
                ->orderByDesc('priority')
                ->oldest('id')
                ->limit(20);

            $items = $queueQuery->get()
                ->when($lockedDonationId !== null, fn ($collection) => $collection->filter(
                    fn ($q): bool => (int) $q->donation_id === $lockedDonationId
                )->values())
                ->map(fn ($q) => DonationAlertDispatched::payload($q->donation));
        }

        $skippedIds = $creator->overlayQueues()
            ->where('state', 'skipped')
            ->where('updated_at', '>=', now()->subMinutes(5))
            ->latest('updated_at')
            ->limit(50)
            ->pluck('public_id');
        $testAlert = $settings['enabled']
            ? Cache::get($this->testAlertCacheKey($creator))
            : null;

        return response()->json([
            'data' => $items,
            'skipped_ids' => $skippedIds,
            'test_alert' => $testAlert,
            'settings' => $settings,
            'control_state' => $controlState,
            'control' => Cache::get("overlay_cmd_{$creator->id}"),
            'tts_settings' => $ttsSettings,
        ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function ack(Request $request, string $token, string $id): JsonResponse
    {
        $state = $request->validate(['state' => ['required', 'in:playing,played,skipped']])['state'];
        $creator = $this->creator($token);

        $query = $creator->overlayQueues()->with('donation');
        $item = ctype_digit($id)
            ? $query->where('donation_id', (int) $id)->first()
            : $query->where('public_id', $id)->first();
        abort_unless($item !== null, 404);

        $lockKey = "overlay_active_lock_{$creator->id}";

        if (in_array($item->state->value, ['queued', 'playing'], true)) {
            $item->update([
                'state' => $state,
                'played_at' => $state === 'played' ? now() : null,
            ]);
        }

        if ($state === 'playing') {
            $donation = $item->donation;
            $mediaType = $donation?->media_type ?: 'text';
            $channel = $mediaType === 'music'
                ? 'music'
                : (in_array($mediaType, ['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'], true) ? 'mediashare' : 'alert');
            $payload = $donation ? DonationAlertDispatched::payload($donation) : null;
            $baseDuration = (int) ($payload['play_duration'] ?? ($creator->overlaySettings()['alert_duration'] ?? 12));
            $ttlSeconds = max(5, min(3602, $baseDuration + 2));

            Cache::put($lockKey, [
                'donation_id' => (int) $item->donation_id,
                'channel' => $channel,
                'started_at' => now()->toIso8601String(),
                'expires_at' => now()->addSeconds($ttlSeconds)->toIso8601String(),
            ], now()->addSeconds($ttlSeconds));
        } elseif (in_array($state, ['played', 'skipped'], true)) {
            $activeLock = Cache::get($lockKey);
            if (! is_array($activeLock) || (int) ($activeLock['donation_id'] ?? 0) === (int) $item->donation_id) {
                Cache::forget($lockKey);
            }
        }

        return response()->json(['message' => 'OK'])->header('Cache-Control', 'no-store, private');
    }

    public function tts(Request $request, string $token, TextToSpeechService $tts): Response
    {
        $creator = $this->creator($token);
        $raw = (string) $request->query('text', '');
        $ttsSettings = $creator->ttsSettings();

        if ($tts->normalize($raw, (int) ($ttsSettings['max_length'] ?? 200)) === '') {
            return response('', 204);
        }

        $result = $tts->synthesize($raw, $ttsSettings);
        if ($result === null || ! is_string($result['audio']) || $result['audio'] === '') {
            return response('', 503);
        }

        return response($result['audio'], 200)
            ->header('Content-Type', $result['content_type'])
            ->header('X-TTS-Provider', $result['provider'])
            ->header('X-TTS-Is-Neural', ($result['is_neural'] ?? false) ? '1' : '0')
            ->header('Cache-Control', 'private, max-age=900');
    }

    private function creator(string $token): Creator
    {
        abort_unless(preg_match('/^(?:[a-f0-9]{64}|[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12})$/', $token) === 1, 404);

        return Creator::where('overlay_token_hash', hash('sha256', $token))->firstOrFail();
    }

    private function testAlertCacheKey(Creator $creator): string
    {
        return 'overlay:test-alert:'.hash('sha256', (string) $creator->overlay_token);
    }
}
