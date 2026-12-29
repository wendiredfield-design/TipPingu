<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OverlayController
{
    public function show(string $token)
    {
        $creator = $this->creator($token);

        return response()
            ->view('overlay', ['creator' => $creator])
            ->header('Cache-Control', 'no-store, private');
    }

    public function pending(string $token): JsonResponse
    {
        $creator = $this->creator($token);
        $items = $creator->overlayQueues()
            ->whereIn('state', ['queued', 'playing'])
            ->whereHas('donation.creator')
            ->with(['donation.creator', 'donation.mediaAsset', 'donation.overlayQueue'])
            ->oldest('id')
            ->limit(20)
            ->get()
            ->map(fn ($q) => DonationAlertDispatched::payload($q->donation));

        $skippedIds = $creator->overlayQueues()
            ->where('state', 'skipped')
            ->where('updated_at', '>=', now()->subMinutes(5))
            ->latest('updated_at')
            ->limit(50)
            ->pluck('donation_id');

        return response()->json(['data' => $items, 'skipped_ids' => $skippedIds])
            ->header('Cache-Control', 'no-store, private');
    }

    public function ack(Request $request, string $token, int $id): JsonResponse
    {
        $state = $request->validate(['state' => ['required', 'in:playing,played']])['state'];
        $creator = $this->creator($token);

        $item = $creator->overlayQueues()->where('donation_id', $id)->first();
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
        abort_unless(Str::isUuid($token), 404);

        $creator = Creator::where('overlay_token', $token)->firstOrFail();
        abort_unless($creator->overlay_enabled, 404);

        return $creator;
    }
}
