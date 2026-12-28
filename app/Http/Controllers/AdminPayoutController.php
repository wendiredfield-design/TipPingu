<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PayoutRequest;
use App\Services\Payout\PayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
        $payout = PayoutRequest::with('creator:id,user_id')->findOrFail($id);
        $this->assertNotSelfAction($request, $payout, 'approve');

        try {
            $updated = $service->approve($payout, $request->user());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        Log::info('payout.approved', [
            'payout_id' => $updated->id,
            'creator_id' => $updated->creator_id,
            'admin_id' => $request->user()->id,
            'amount' => (string) $updated->amount,
            'admin_fee' => (string) $updated->admin_fee,
            'status' => $updated->status->value,
        ]);

        return response()->json(['message' => 'Payout disetujui.', 'payout' => $updated]);
    }

    public function markPaid(Request $request, int $id, PayoutService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'transfer_reference' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        $payout = PayoutRequest::with('creator:id,user_id')->findOrFail($id);
        $this->assertNotSelfAction($request, $payout, 'pay');

        try {
            $updated = $service->markPaid($payout, $request->user(), $data['transfer_reference']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        Log::info('payout.paid', [
            'payout_id' => $updated->id,
            'creator_id' => $updated->creator_id,
            'admin_id' => $request->user()->id,
            'amount' => (string) $updated->amount,
            'admin_fee' => (string) $updated->admin_fee,
            'transfer_reference' => $updated->transfer_reference,
            'status' => $updated->status->value,
        ]);

        return response()->json(['message' => 'Payout ditandai selesai dibayar.', 'payout' => $updated]);
    }

    public function reject(Request $request, int $id, PayoutService $service): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $payout = PayoutRequest::with('creator:id,user_id')->findOrFail($id);
        $this->assertNotSelfAction($request, $payout, 'reject');

        try {
            $updated = $service->reject($payout, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        Log::info('payout.rejected', [
            'payout_id' => $updated->id,
            'creator_id' => $updated->creator_id,
            'admin_id' => $request->user()->id,
            'amount' => (string) $updated->amount,
            'admin_fee' => (string) $updated->admin_fee,
            'reason' => $updated->rejection_reason,
            'status' => $updated->status->value,
        ]);

        return response()->json(['message' => 'Payout ditolak dan saldo dikembalikan.', 'payout' => $updated]);
    }

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->is_admin && $user->tokenCan('admin:payout'), 403, 'Akses khusus admin.');
    }

    private function assertNotSelfAction(Request $request, PayoutRequest $payout, string $action): void
    {
        $user = $request->user();
        if ($payout->creator !== null && (int) $payout->creator->user_id === (int) $user->id) {
            Log::warning('payout.self_action_blocked', [
                'payout_id' => $payout->id,
                'creator_id' => $payout->creator_id,
                'admin_id' => $user->id,
                'action' => $action,
            ]);

            abort(403, 'Admin tidak dapat memproses payout miliknya sendiri.');
        }
    }
}
