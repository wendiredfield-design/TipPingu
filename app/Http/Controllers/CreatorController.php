<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlSkip;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreatorController
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Login gagal');

        return response()->json(['token' => $user->createToken('dashboard', ['*'], now()->addDay())->plainTextToken]);
    }

    public function donations(Request $request): JsonResponse
    {
        $f = $request->validate(['status' => 'nullable|in:pending,paid,expired,failed,refunded', 'date' => 'nullable|date']);
        $creator = $request->user()->creator;

        $page = $creator->donations()
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['date'] ?? null, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('id')->paginate(30);

        return response()->json($page->toArray() + ['overlay_url' => url("/overlay/{$creator->overlay_token}")]);
    }

    public function skip(Request $request): JsonResponse
    {
        $creator = $request->user()->creator;
        $item = $creator->overlayQueues()->whereIn('state', ['playing', 'queued'])
            ->orderByRaw("state = 'playing' desc")->oldest('id')->first();

        if ($item) {
            $item->update(['state' => 'skipped']);
            OverlayControlSkip::dispatch($creator->overlay_token, (int) $item->donation_id);
        }

        return response()->json(['message' => 'OK']);
    }

    public function replay(Request $request, int $id): JsonResponse
    {
        $donation = $request->user()->creator->donations()->where('status', 'paid')->findOrFail($id);
        $donation->overlayQueue()->update(['state' => 'queued', 'played_at' => null]);
        DonationAlertDispatched::dispatch($donation);

        return response()->json(['message' => 'OK']);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $creator = $request->user()->creator;
        $creator->forceFill(['overlay_token' => (string) Str::uuid()])->save();

        return response()->json(['overlay_url' => url("/overlay/{$creator->overlay_token}")]);
    }
}
