<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\DonationStatus;
use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Models\Donation;
use App\Services\Payment\PaymentGateway;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessPaidDonation implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public int $uniqueFor = 60;

    public array $backoff = [5, 15, 60, 180];

    public function __construct(public string $orderId) {}

    public function uniqueId(): string
    {
        return $this->orderId;
    }

    public function handle(PaymentGateway $gateway, WalletService $wallet): void
    {
        if (! Donation::where('order_id', $this->orderId)->exists()) {
            return;
        }

        $remote = $gateway->status($this->orderId);
        $state = is_string($remote['transaction_status'] ?? null) ? strtolower($remote['transaction_status']) : null;
        $fraudStatus = is_string($remote['fraud_status'] ?? null) ? strtolower($remote['fraud_status']) : null;
        $remoteOrderId = $remote['order_id'] ?? null;
        $remoteTxId = $remote['transaction_id'] ?? null;
        $remoteCurrency = isset($remote['currency']) && is_string($remote['currency']) ? strtoupper($remote['currency']) : null;
        $remotePaymentType = isset($remote['payment_type']) && is_string($remote['payment_type']) ? strtolower($remote['payment_type']) : null;
        $remoteGross = isset($remote['gross_amount']) ? (string) $remote['gross_amount'] : null;

        DB::transaction(function () use (
            $wallet,
            $state,
            $fraudStatus,
            $remoteOrderId,
            $remoteTxId,
            $remoteCurrency,
            $remotePaymentType,
            $remoteGross
        ): void {
            $donation = Donation::where('order_id', $this->orderId)->lockForUpdate()->firstOrFail();

            if (! is_string($remoteOrderId) || ! hash_equals($donation->order_id, $remoteOrderId)) {
                Log::error('donation.order_id_mismatch', ['order_id' => $this->orderId]);

                return;
            }

            if (! is_string($remoteTxId) || trim($remoteTxId) === '') {
                Log::error('donation.missing_transaction_id', ['order_id' => $this->orderId]);

                return;
            }

            if ($donation->midtrans_transaction_id !== null && ! hash_equals($donation->midtrans_transaction_id, $remoteTxId)) {
                Log::error('donation.transaction_id_mismatch', ['order_id' => $this->orderId]);

                return;
            }

            $expectedCurrency = strtoupper((string) config('donation.currency', 'IDR'));
            if ($remoteCurrency !== null && $remoteCurrency !== $expectedCurrency) {
                Log::error('donation.currency_mismatch', ['order_id' => $this->orderId, 'currency' => $remoteCurrency]);

                return;
            }

            $allowedTypes = config('donation.allowed_payment_types', ['qris']);
            if ($remotePaymentType !== null && ! in_array($remotePaymentType, $allowedTypes, true)) {
                Log::error('donation.payment_type_rejected', ['order_id' => $this->orderId, 'payment_type' => $remotePaymentType]);

                return;
            }

            if ($remoteGross === null || ! preg_match('/^\d+(\.\d{1,2})?$/', $remoteGross)) {
                Log::error('donation.invalid_gross_amount', ['order_id' => $this->orderId]);

                return;
            }

            if (bccomp($remoteGross, (string) $donation->gross_amount, 2) !== 0) {
                Log::error('donation.amount_mismatch', ['order_id' => $this->orderId]);

                return;
            }

            // Refund / Chargeback handling on already-paid donations
            if (in_array($state, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
                $this->handleReversal($donation, $wallet, $state);

                return;
            }

            if (in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
                return;
            }

            if (in_array($state, ['expire', 'deny', 'cancel'], true) || $fraudStatus === 'deny') {
                $newStatus = $state === 'expire' ? DonationStatus::Expired : DonationStatus::Failed;
                $donation->update([
                    'status' => $newStatus->value,
                    'fraud_status' => $fraudStatus,
                    'midtrans_transaction_id' => $donation->midtrans_transaction_id ?? $remoteTxId,
                ]);
                CreatorDonationUpdated::dispatch($donation);

                return;
            }

            // Only settlement OR capture with fraud_status == accept may credit the wallet
            $isPaid = ($state === 'settlement' && ($fraudStatus === null || $fraudStatus === 'accept'))
                || ($state === 'capture' && $fraudStatus === 'accept');

            if (! $isPaid) {
                if ($fraudStatus === 'challenge') {
                    $donation->update(['fraud_status' => 'challenge']);
                    Log::warning('donation.fraud_challenge', ['order_id' => $this->orderId]);
                }

                return;
            }

            $fee = bcadd(bcmul((string) $donation->gross_amount, (string) config('donation.mdr_rate', '0.007'), 6), '0.005', 2);
            $net = bcsub((string) $donation->gross_amount, $fee, 2);

            if (bccomp($net, '0', 2) <= 0) {
                Log::error('donation.non_positive_net_amount', ['order_id' => $this->orderId]);

                return;
            }

            $donation->update([
                'status' => DonationStatus::Paid->value,
                'midtrans_transaction_id' => $donation->midtrans_transaction_id ?? $remoteTxId,
                'payment_type' => $remotePaymentType ?? $donation->payment_type,
                'fraud_status' => $fraudStatus ?? 'accept',
                'fee_amount' => $fee,
                'net_amount' => $net,
                'paid_at' => now(),
            ]);

            $wallet->creditDonation($donation, $net);

            $donation->overlayQueue()->firstOrCreate(
                ['donation_id' => $donation->id],
                ['creator_id' => $donation->creator_id, 'state' => 'queued'],
            );

            DonationAlertDispatched::dispatch($donation);
            CreatorDonationUpdated::dispatch($donation);
            Log::info('donation.paid', ['order_id' => $this->orderId]);
        }, 3);
    }

    private function handleReversal(Donation $donation, WalletService $wallet, string $state): void
    {
        if ($donation->status !== DonationStatus::Paid) {
            return;
        }

        $net = bcadd((string) $donation->net_amount, '0', 2);
        if (bccomp($net, '0', 2) <= 0) {
            return;
        }

        $wallet->reverseDonation($donation, $net, $state, $state);

        $donation->update([
            'status' => DonationStatus::Refunded->value,
            'refund_amount' => $net,
            'refunded_at' => now(),
        ]);

        CreatorDonationUpdated::dispatch($donation);
        Log::warning('donation.reversed', ['order_id' => $this->orderId, 'state' => $state]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('donation.job_failed', [
            'order_id' => $this->orderId,
            'error' => $exception->getMessage(),
        ]);
    }
}
