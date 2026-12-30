<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        $channel = $request->query('channel');
        $items = collect();

        if ($settings['enabled']) {
            $queueQuery = $creator->overlayQueues()
                ->whereIn('state', ['queued', 'playing'])
                ->whereHas('donation', function ($query) use ($settings, $channel) {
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
                        $query->whereIn('media_type', ['video_link', 'voice_note', 'audio']);
                    } elseif ($channel === 'music') {
                        $query->where('media_type', 'music');
                    }
                })
                ->whereHas('donation.creator')
                ->with(['donation.creator', 'donation.mediaAsset', 'donation.overlayQueue'])
                ->oldest('id')
                ->limit(20);

            $items = $queueQuery->get()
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
        ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function ack(Request $request, string $token, string $id): JsonResponse
    {
        $state = $request->validate(['state' => ['required', 'in:playing,played']])['state'];
        $creator = $this->creator($token);

        $query = $creator->overlayQueues();
        $item = ctype_digit($id)
            ? $query->where('donation_id', (int) $id)->first()
            : $query->where('public_id', $id)->first();
        abort_unless($item !== null, 404);

        if (in_array($item->state->value, ['queued', 'playing'], true)) {
            $item->update([
                'state' => $state,
                'played_at' => $state === 'played' ? now() : null,
            ]);
        }

        return response()->json(['message' => 'OK'])->header('Cache-Control', 'no-store, private');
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
