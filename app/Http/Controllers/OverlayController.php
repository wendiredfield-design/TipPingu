<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OverlayController
{
    public function pending(string $token): JsonResponse
    {
        $items = $this->creator($token)->overlayQueues()
            ->whereIn('state', ['queued', 'playing'])->with('donation.creator')->oldest('id')->limit(20)->get()
            ->map(fn ($q) => DonationAlertDispatched::payload($q->donation));

        return response()->json(['data' => $items]);
    }

    public function ack(Request $request, string $token, int $id): JsonResponse
    {
        $state = $request->validate(['state' => 'required|in:playing,played'])['state'];

        $this->creator($token)->overlayQueues()
            ->where('donation_id', $id)->whereIn('state', ['queued', 'playing'])
            ->update(['state' => $state, 'played_at' => $state === 'played' ? now() : null]);

        return response()->json(['message' => 'OK']);
    }

    private function creator(string $token): Creator
    {
        return Creator::where('overlay_token', $token)->firstOrFail();
    }
}
