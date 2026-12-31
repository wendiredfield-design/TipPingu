<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\DonationStatus;
use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Mail\DonationReceivedMail;
use App\Models\Donation;
use App\Services\Payment\PaymentGateway;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
        if ((string) ($remote['status_code'] ?? '') === '404') {
            // Midtrans has no transaction yet (e.g. Snap page not opened by the donor)
            return;
        }
        $state = is_string($remote['transaction_status'] ?? null) ? strtolower($remote['transaction_status']) : null;
        $fraudStatus = is_string($remote['fraud_status'] ?? null) ? strtolower($remote['fraud_status']) : null;
        $remoteOrderId = $remote['order_id'] ?? null;
        $remoteTxId = $remote['transaction_id'] ?? null;
        $remoteCurrency = isset($remote['currency']) && is_string($remote['currency']) ? strtoupper($remote['currency']) : null;
        $remotePaymentType = isset($remote['payment_type']) && is_string($remote['payment_type']) ? strtolower($remote['payment_type']) : null;
        $remoteGross = isset($remote['gross_amount']) ? (string) $remote['gross_amount'] : null;

        $paidDonationForMail = null;

        DB::transaction(function () use (
            &$paidDonationForMail,
            $wallet,
            $remote,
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
                $this->handleReversal($donation, $wallet, $state, $remote);

                return;
            }

            if (in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
                return;
            }

            if (in_array($state, ['expire', 'deny', 'cancel', 'failure'], true) || $fraudStatus === 'deny') {
                $newStatus = $state === 'expire' ? DonationStatus::Expired : DonationStatus::Failed;
                $donation->forceFill([
                    'status' => $newStatus->value,
                    'fraud_status' => $fraudStatus,
                    'midtrans_transaction_id' => $donation->midtrans_transaction_id ?? $remoteTxId,
                ])->save();

                Log::info($newStatus === DonationStatus::Expired ? 'donation.expired' : 'donation.failed', [
                    'creator_id' => $donation->creator_id,
                    'donation_id' => $donation->id,
                    'order_id' => $this->orderId,
                    'remote_status' => $state,
                    'fraud_status' => $fraudStatus,
                ]);

                CreatorDonationUpdated::dispatch($donation);

                return;
            }

            // Only settlement OR capture with fraud_status == accept may credit the wallet
            $isPaid = ($state === 'settlement' && ($fraudStatus === null || $fraudStatus === 'accept'))
                || ($state === 'capture' && $fraudStatus === 'accept');

            if (! $isPaid) {
                if ($fraudStatus === 'challenge') {
                    $donation->forceFill(['fraud_status' => 'challenge'])->save();
                    Log::warning('donation.fraud_challenge', ['order_id' => $this->orderId]);
                }

                return;
            }

            // M-8: Use MDR rate snapshot captured when donation was created (fallback to config for legacy rows)
            $mdrRate = $donation->mdr_rate !== null
                ? (string) $donation->mdr_rate
                : (string) config('donation.mdr_rate', '0.007');
            $fee = bcadd(bcmul((string) $donation->gross_amount, $mdrRate, 6), '0.005', 2);
            $net = bcsub((string) $donation->gross_amount, $fee, 2);

            if (bccomp($net, '0', 2) <= 0) {
                Log::error('donation.non_positive_net_amount', ['order_id' => $this->orderId]);

                return;
            }

            $donation->forceFill([
                'status' => DonationStatus::Paid->value,
                'midtrans_transaction_id' => $donation->midtrans_transaction_id ?? $remoteTxId,
                'payment_type' => $remotePaymentType ?? $donation->payment_type,
                'fraud_status' => $fraudStatus ?? 'accept',
                'fee_amount' => $fee,
                'net_amount' => $net,
                'paid_at' => now(),
            ])->save();

            $wallet->creditDonation($donation, $net);

            $donation->overlayQueue()->firstOrCreate(
                ['donation_id' => $donation->id],
                ['creator_id' => $donation->creator_id, 'state' => 'queued'],
            );

            DonationAlertDispatched::dispatch($donation);
            CreatorDonationUpdated::dispatch($donation);
            Log::info('donation.paid', ['order_id' => $this->orderId]);
            $paidDonationForMail = $donation;
        }, 3);

        if ($paidDonationForMail !== null) {
            try {
                $creatorEmail = $paidDonationForMail->creator?->user?->email;
                if (is_string($creatorEmail) && $creatorEmail !== '') {
                    Mail::to($creatorEmail)->send(new DonationReceivedMail($paidDonationForMail));
                }
            } catch (\Throwable $e) {
                Log::warning('mail.donation_received_failed', ['order_id' => $this->orderId, 'error' => $e->getMessage()]);
            }
        }
    }

    private function handleReversal(Donation $donation, WalletService $wallet, string $state, array $remote): void
    {
        if (! in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
            return;
        }

        $net = bcadd((string) $donation->net_amount, '0', 2);
        $gross = bcadd((string) $donation->gross_amount, '0', 2);
        if (bccomp($net, '0', 2) <= 0 || bccomp($gross, '0', 2) <= 0) {
            return;
        }

        $alreadyReversed = bcadd((string) ($donation->refund_amount ?? '0'), '0', 2);
        $remaining = bcsub($net, $alreadyReversed, 2);
        if (bccomp($remaining, '0', 2) <= 0) {
            return;
        }

        $isPartial = in_array($state, ['partial_refund', 'partial_chargeback'], true);
        if ($isPartial) {
            $remoteRefundGross = $this->extractCumulativeRefundGross($remote);
            if ($remoteRefundGross === null || bccomp($remoteRefundGross, '0', 2) <= 0) {
                Log::warning('donation.partial_refund_missing_amount', ['order_id' => $this->orderId, 'state' => $state]);

                return;
            }

            // Convert cumulative gross refund into creator net reversal proportionally
            if (bccomp($remoteRefundGross, $gross, 2) >= 0) {
                $targetCumulative = $net;
            } else {
                $exact = bcdiv(bcmul($remoteRefundGross, $net, 6), $gross, 6);
                $targetCumulative = bcadd($exact, '0.005', 2);
                if (bccomp($targetCumulative, $net, 2) > 0) {
                    $targetCumulative = $net;
                }
            }
        } else {
            $targetCumulative = $net;
        }

        $delta = bcsub($targetCumulative, $alreadyReversed, 2);
        if (bccomp($delta, '0', 2) <= 0) {
            // Duplicate or stale webhook — cumulative amount already reversed
            return;
        }

        if (bccomp($delta, $remaining, 2) > 0) {
            $delta = $remaining;
        }

        $newCumulative = bcadd($alreadyReversed, $delta, 2);
        $externalKey = "donation:{$donation->id}:{$state}:cum:{$newCumulative}";

        $refund = $wallet->reverseDonationWithLiability($donation, $delta, $newCumulative, $state, $externalKey);
        if ($refund === null) {
            return;
        }

        $fullyRefunded = bccomp($newCumulative, $net, 2) >= 0;
        $donation->forceFill([
            'status' => $fullyRefunded ? DonationStatus::Refunded->value : DonationStatus::Paid->value,
            'refund_amount' => $newCumulative,
            'refunded_at' => $fullyRefunded ? now() : $donation->refunded_at,
        ])->save();

        CreatorDonationUpdated::dispatch($donation);
        Log::warning('donation.reversed', [
            'creator_id' => $donation->creator_id,
            'donation_id' => $donation->id,
            'order_id' => $this->orderId,
            'state' => $state,
            'delta' => $delta,
            'cumulative' => $newCumulative,
            'fully_refunded' => $fullyRefunded,
        ]);
    }

    private function extractCumulativeRefundGross(array $remote): ?string
    {
        if (isset($remote['refund_amount']) && is_numeric((string) $remote['refund_amount'])) {
            $val = (string) $remote['refund_amount'];
            if (preg_match('/^\d+(\.\d{1,2})?$/', $val)) {
                return bcadd($val, '0', 2);
            }
        }

        if (isset($remote['refunds']) && is_array($remote['refunds'])) {
            $sum = '0.00';
            foreach ($remote['refunds'] as $item) {
                $amt = is_array($item) ? (string) ($item['refund_amount'] ?? '') : '';
                if ($amt !== '' && preg_match('/^\d+(\.\d{1,2})?$/', $amt)) {
                    $sum = bcadd($sum, $amt, 2);
                }
            }

            return bccomp($sum, '0', 2) > 0 ? $sum : null;
        }

        return null;
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('donation.job_failed', [
            'order_id' => $this->orderId,
            'error' => $exception->getMessage(),
        ]);
    }
}
