<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PayoutRequest;
use App\Services\Payout\PayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPayoutController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $status = $request->validate([
            'status' => ['nullable', 'in:requested,approved,paid,rejected'],
        ])['status'] ?? null;

        $page = PayoutRequest::with('creator:id,username,display_name')
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->paginate(30);

        return response()->json($page);
    }

    public function approve(Request $request, int $id, PayoutService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $payout = PayoutRequest::findOrFail($id);

        try {
            $updated = $service->approve($payout, $request->user());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['message' => 'Payout disetujui.', 'payout' => $updated]);
    }

    public function markPaid(Request $request, int $id, PayoutService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'transfer_reference' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        $payout = PayoutRequest::findOrFail($id);

        try {
            $updated = $service->markPaid($payout, $request->user(), $data['transfer_reference']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['message' => 'Payout ditandai selesai dibayar.', 'payout' => $updated]);
    }

    public function reject(Request $request, int $id, PayoutService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $payout = PayoutRequest::findOrFail($id);

        try {
            $updated = $service->reject($payout, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['message' => 'Payout ditolak dan saldo dikembalikan.', 'payout' => $updated]);
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->is_admin && $user->tokenCan('admin:payout'), 403, 'Akses khusus admin.');
    }
}
