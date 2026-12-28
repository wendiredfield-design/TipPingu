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
    public function pending(string $token): JsonResponse
    {
        $items = $this->creator($token)->overlayQueues()
            ->whereIn('state', ['queued', 'playing'])
            ->whereHas('donation.creator')
            ->with(['donation.creator', 'donation.mediaAsset'])
            ->oldest('id')
            ->limit(20)
            ->get()
            ->map(fn ($q) => DonationAlertDispatched::payload($q->donation));

        return response()->json(['data' => $items])->header('Cache-Control', 'no-store, private');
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

        return Creator::where('overlay_token', $token)->firstOrFail();
    }
}
