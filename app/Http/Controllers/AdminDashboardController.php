<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController
{
    public function overview(): JsonResponse
    {
        $paidQuery = Donation::where('status', 'paid');

        $feeTotal = (string) ((clone $paidQuery)->sum('fee_amount') ?? '0');
        $volumeTotal = (string) ((clone $paidQuery)->sum('gross_amount') ?? '0');
        $paidCount = (clone $paidQuery)->count();
        $creatorsTotal = Creator::count();
        $usersTotal = User::count();

        $recent = Donation::with('creator:id,username,display_name')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Donation $d): array => $this->formatDonation($d));

        return response()->json([
            'summary' => [
                'fee_total' => bcadd($feeTotal, '0', 2),
                'volume_total' => bcadd($volumeTotal, '0', 2),
                'creators_total' => $creatorsTotal,
                'users_total' => $usersTotal,
                'paid_count' => $paidCount,
            ],
            'recent_donations' => $recent,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function transactions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:paid,pending,expired,failed,refunded,expired_failed'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $data['status'] ?? null;
        $search = isset($data['q']) ? trim((string) $data['q']) : '';

        $page = Donation::with('creator:id,username,display_name')
            ->when($status === 'expired_failed', fn ($q) => $q->whereIn('status', ['expired', 'failed']))
            ->when($status && $status !== 'expired_failed', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like): void {
                    $inner->where('order_id', 'like', $like)
                        ->orWhere('donor_name', 'like', $like)
                        ->orWhereHas('creator', function ($cq) use ($like): void {
                            $cq->where('display_name', 'like', $like)
                                ->orWhere('username', 'like', $like);
                        });
                });
            })
            ->latest('id')
            ->paginate(20);

        $page->through(fn (Donation $d): array => $this->formatDonation($d));

        return response()->json($page->toArray())->header('Cache-Control', 'no-store, private');
    }

    public function users(Request $request, WalletService $wallet): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $search = isset($data['q']) ? trim((string) $data['q']) : '';

        $page = User::with(['creator' => fn ($q) => $q->withCount(['donations as paid_donations_count' => fn ($dq) => $dq->where('status', 'paid')])])
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('creator', function ($cq) use ($like): void {
                            $cq->where('username', 'like', $like)
                                ->orWhere('display_name', 'like', $like);
                        });
                });
            })
            ->latest('id')
            ->paginate(20);

        $page->through(function (User $u) use ($wallet): array {
            $creator = $u->creator;

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'avatar_url' => $u->profile_photo_url,
                'is_admin' => (bool) $u->is_admin,
                'has_creator' => $creator !== null,
                'username' => $creator?->username,
                'display_name' => $creator?->display_name,
                'donate_url' => $creator ? url("/u/{$creator->username}") : null,
                'paid_donations_count' => $creator ? (int) ($creator->paid_donations_count ?? 0) : 0,
                'wallet_balance' => $creator ? $wallet->getBalance($creator) : '0.00',
                'created_at' => $u->created_at?->toIso8601String(),
            ];
        });

        return response()->json($page->toArray())->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDonation(Donation $d): array
    {
        return [
            'id' => $d->id,
            'order_id' => $d->order_id,
            'created_at' => $d->created_at?->toIso8601String(),
            'creator_username' => $d->creator?->username,
            'creator_name' => $d->creator?->display_name ?: $d->creator?->username ?: '-',
            'donor_name' => $d->donor_name,
            'gross_amount' => (string) $d->gross_amount,
            'fee_amount' => (string) $d->fee_amount,
            'net_amount' => (string) $d->net_amount,
            'status' => $d->status?->value ?? (string) $d->status,
            'media_type' => $d->media_type ?: 'text',
        ];
    }
}
