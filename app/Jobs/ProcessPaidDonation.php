<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\WalletLedger;
use App\Services\Payment\PaymentGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessPaidDonation implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [5, 15, 60, 180];

    public function __construct(public string $orderId) {}

    public function handle(PaymentGateway $gateway): void
    {
        if (! Donation::where('order_id', $this->orderId)->exists()) {
            return;
        }

        $remote = $gateway->status($this->orderId);
        $state = $remote['transaction_status'] ?? null;

        DB::transaction(function () use ($remote, $state): void {
            $donation = Donation::where('order_id', $this->orderId)->lockForUpdate()->firstOrFail();

            if (in_array($donation->status->value, ['paid', 'refunded'], true)) {
                return;
            }

            if (in_array($state, ['expire', 'deny', 'cancel'], true)) {
                $donation->update(['status' => $state === 'expire' ? 'expired' : 'failed']);

                return;
            }

            if ($state !== 'settlement') {
                return;
            }

            if (bccomp((string) $remote['gross_amount'], $donation->gross_amount, 2) !== 0) {
                Log::error('donation.amount_mismatch', ['order_id' => $this->orderId]);

                return;
            }

            $fee = bcadd(bcmul($donation->gross_amount, config('donation.mdr_rate'), 6), '0.005', 2);
            $net = bcsub($donation->gross_amount, $fee, 2);
            $donation->update(['status' => 'paid', 'fee_amount' => $fee, 'net_amount' => $net, 'paid_at' => now()]);

            Creator::whereKey($donation->creator_id)->lockForUpdate()->firstOrFail();
            $balance = WalletLedger::where('creator_id', $donation->creator_id)
                ->latest('id')->lockForUpdate()->value('balance_after') ?? '0';

            WalletLedger::create([
                'creator_id' => $donation->creator_id,
                'reference_type' => 'donation',
                'reference_id' => $donation->id,
                'direction' => 'credit',
                'amount' => $net,
                'balance_after' => bcadd((string) $balance, $net, 2),
                'description' => "Donasi {$donation->order_id}",
            ]);

            $donation->overlayQueue()->create(['creator_id' => $donation->creator_id, 'state' => 'queued']);
            DonationAlertDispatched::dispatch($donation);
            Log::info('donation.paid', ['order_id' => $this->orderId]);
        }, 3);
    }
}
