<?php

declare(strict_types=1);

namespace App\Services\Wallet;

use App\Enums\LedgerDirection;
use App\Enums\LedgerReference;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\DonationRefund;
use App\Models\LiabilityLedger;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\WalletAdjustment;
use App\Models\WalletLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletService
{
    public function getBalance(Creator $creator): string
    {
        $latest = WalletLedger::where('creator_id', $creator->id)
            ->latest('id')
            ->value('balance_after');

        return bcadd((string) ($latest ?? '0'), '0', 2);
    }

    public function getLockedBalance(Creator $creator): string
    {
        return $this->inTransaction(function () use ($creator): string {
            Creator::whereKey($creator->id)->lockForUpdate()->firstOrFail();

            return $this->lockedBalance($creator->id);
        });
    }

    public function getLiabilityBalance(Creator $creator): string
    {
        $latest = LiabilityLedger::where('creator_id', $creator->id)
            ->latest('id')
            ->value('liability_after');

        return bcadd((string) ($latest ?? '0'), '0', 2);
    }

    public function verifyConsistency(Creator $creator): array
    {
        $credits = (string) (WalletLedger::where('creator_id', $creator->id)
            ->where('direction', LedgerDirection::Credit->value)
            ->sum('amount') ?? '0');

        $debits = (string) (WalletLedger::where('creator_id', $creator->id)
            ->where('direction', LedgerDirection::Debit->value)
            ->sum('amount') ?? '0');

        $computed = bcsub(bcadd($credits, '0', 2), bcadd($debits, '0', 2), 2);
        $latest = $this->getBalance($creator);

        return [
            'credits' => bcadd($credits, '0', 2),
            'debits' => bcadd($debits, '0', 2),
            'computed_balance' => $computed,
            'ledger_balance' => $latest,
            'consistent' => bccomp($computed, $latest, 2) === 0 && bccomp($latest, '0', 2) >= 0,
        ];
    }

    public function verifyLiabilityConsistency(Creator $creator): array
    {
        $increases = (string) (LiabilityLedger::where('creator_id', $creator->id)
            ->where('direction', 'increase')
            ->sum('amount') ?? '0');

        $decreases = (string) (LiabilityLedger::where('creator_id', $creator->id)
            ->where('direction', 'decrease')
            ->sum('amount') ?? '0');

        $computed = bcsub(bcadd($increases, '0', 2), bcadd($decreases, '0', 2), 2);
        $latest = $this->getLiabilityBalance($creator);

        return [
            'increases' => bcadd($increases, '0', 2),
            'decreases' => bcadd($decreases, '0', 2),
            'computed_liability' => $computed,
            'ledger_liability' => $latest,
            'consistent' => bccomp($computed, $latest, 2) === 0 && bccomp($latest, '0', 2) >= 0,
        ];
    }

    /**
     * Credit a paid donation atomically with auto-offset against outstanding liability.
     * Returns null when 100% of net income is consumed to settle liability.
     */
    public function creditDonation(Donation $donation, string $netAmount): ?WalletLedger
    {
        $amount = $this->assertPositiveAmount($netAmount);
        $refKey = "donation:{$donation->id}:credit";
        $offsetKey = "liability:offset:donation:{$donation->id}";

        return $this->inTransaction(function () use ($donation, $amount, $refKey, $offsetKey): ?WalletLedger {
            Creator::whereKey($donation->creator_id)->lockForUpdate()->firstOrFail();

            $existingWallet = WalletLedger::where('reference_key', $refKey)->first();
            if ($existingWallet) {
                return $existingWallet;
            }

            // If an offset entry already exists without a wallet credit, 100% went to liability
            if (LiabilityLedger::where('reference_key', $offsetKey)->exists()) {
                return null;
            }

            $outstanding = $this->lockedLiability($donation->creator_id);
            $offset = '0.00';
            $walletCredit = $amount;

            if (bccomp($outstanding, '0', 2) > 0) {
                $offset = bccomp($amount, $outstanding, 2) >= 0 ? $outstanding : $amount;
                $walletCredit = bcsub($amount, $offset, 2);
                $newLiability = bcsub($outstanding, $offset, 2);

                LiabilityLedger::create([
                    'creator_id' => $donation->creator_id,
                    'donation_id' => $donation->id,
                    'donation_refund_id' => null,
                    'reference_type' => 'settlement_offset',
                    'reference_key' => $offsetKey,
                    'direction' => 'decrease',
                    'amount' => $offset,
                    'liability_after' => $newLiability,
                    'description' => "Pelunasan liability dari donasi {$donation->order_id}",
                ]);

                Log::info('liability.settled', [
                    'creator_id' => $donation->creator_id,
                    'donation_id' => $donation->id,
                    'order_id' => $donation->order_id,
                    'reference_key' => $offsetKey,
                    'amount' => $offset,
                    'liability_after' => $newLiability,
                ]);
            }

            if (bccomp($walletCredit, '0', 2) <= 0) {
                return null;
            }

            $balance = $this->lockedBalance($donation->creator_id);

            return WalletLedger::create([
                'creator_id' => $donation->creator_id,
                'reference_type' => LedgerReference::Donation->value,
                'reference_id' => $donation->id,
                'reference_key' => $refKey,
                'direction' => LedgerDirection::Credit->value,
                'amount' => $walletCredit,
                'balance_after' => bcadd($balance, $walletCredit, 2),
                'description' => bccomp($offset, '0', 2) > 0
                    ? "Donasi {$donation->order_id} (setelah offset liability {$offset})"
                    : "Donasi {$donation->order_id}",
            ]);
        });
    }

    /**
     * Reverse a donation atomically WITHOUT ever allowing a negative wallet balance.
     * Any shortfall beyond the available wallet balance is recorded permanently in liability_ledgers.
     */
    public function reverseDonationWithLiability(
        Donation $donation,
        string $deltaAmount,
        string $cumulativeAmount,
        string $eventType,
        string $externalKey,
    ): ?DonationRefund {
        $delta = $this->assertPositiveAmount($deltaAmount);
        $cumulative = $this->assertPositiveAmount($cumulativeAmount);

        return $this->inTransaction(function () use ($donation, $delta, $cumulative, $eventType, $externalKey): ?DonationRefund {
            Creator::whereKey($donation->creator_id)->lockForUpdate()->firstOrFail();

            if (DonationRefund::where('external_key', $externalKey)->exists()) {
                return null;
            }

            $walletBalance = $this->lockedBalance($donation->creator_id);
            $walletDebit = '0.00';

            if (bccomp($walletBalance, '0', 2) > 0) {
                $walletDebit = bccomp($walletBalance, $delta, 2) >= 0 ? $delta : $walletBalance;
            }

            $liabilityIncrease = bcsub($delta, $walletDebit, 2);
            $ledger = null;

            if (bccomp($walletDebit, '0', 2) > 0) {
                $hasDonationDebit = WalletLedger::where('reference_type', LedgerReference::Donation->value)
                    ->where('reference_id', $donation->id)
                    ->where('direction', LedgerDirection::Debit->value)
                    ->exists();

                if (! $hasDonationDebit) {
                    $ledger = WalletLedger::create([
                        'creator_id' => $donation->creator_id,
                        'reference_type' => LedgerReference::Donation->value,
                        'reference_id' => $donation->id,
                        'reference_key' => $externalKey,
                        'direction' => LedgerDirection::Debit->value,
                        'amount' => $walletDebit,
                        'balance_after' => bcsub($walletBalance, $walletDebit, 2),
                        'description' => "Reversal {$donation->order_id}: {$eventType}",
                    ]);
                } else {
                    $adjustment = WalletAdjustment::create([
                        'creator_id' => $donation->creator_id,
                        'direction' => LedgerDirection::Debit->value,
                        'amount' => $walletDebit,
                        'reason' => "Reversal {$donation->order_id}: {$eventType} (kumulatif {$cumulative})",
                        'reference_key' => $externalKey,
                        'created_by' => null,
                    ]);

                    $ledger = WalletLedger::create([
                        'creator_id' => $donation->creator_id,
                        'reference_type' => LedgerReference::Adjustment->value,
                        'reference_id' => $adjustment->id,
                        'reference_key' => $externalKey,
                        'direction' => LedgerDirection::Debit->value,
                        'amount' => $walletDebit,
                        'balance_after' => bcsub($walletBalance, $walletDebit, 2),
                        'description' => "Reversal {$donation->order_id}: {$eventType} (kumulatif {$cumulative})",
                    ]);
                }
            }

            $refund = DonationRefund::create([
                'donation_id' => $donation->id,
                'creator_id' => $donation->creator_id,
                'event_type' => $eventType,
                'external_key' => $externalKey,
                'amount' => $delta,
                'cumulative_amount' => $cumulative,
                'wallet_ledger_id' => $ledger?->id,
            ]);

            if (bccomp($liabilityIncrease, '0', 2) > 0) {
                $prevLiability = $this->lockedLiability($donation->creator_id);
                $newLiability = bcadd($prevLiability, $liabilityIncrease, 2);
                $liabilityRefType = str_contains($eventType, 'chargeback') ? 'chargeback' : 'refund';
                $liabilityKey = "liability:{$externalKey}";

                LiabilityLedger::create([
                    'creator_id' => $donation->creator_id,
                    'donation_id' => $donation->id,
                    'donation_refund_id' => $refund->id,
                    'reference_type' => $liabilityRefType,
                    'reference_key' => $liabilityKey,
                    'direction' => 'increase',
                    'amount' => $liabilityIncrease,
                    'liability_after' => $newLiability,
                    'description' => "Liability {$eventType} donasi {$donation->order_id}",
                ]);

                Log::warning('liability.created', [
                    'creator_id' => $donation->creator_id,
                    'donation_id' => $donation->id,
                    'donation_refund_id' => $refund->id,
                    'order_id' => $donation->order_id,
                    'reference_type' => $liabilityRefType,
                    'reference_key' => $liabilityKey,
                    'amount' => $liabilityIncrease,
                    'liability_after' => $newLiability,
                ]);
            }

            $eventName = str_contains($eventType, 'chargeback') ? 'donation.chargeback' : 'donation.refunded';
            Log::warning($eventName, [
                'creator_id' => $donation->creator_id,
                'donation_id' => $donation->id,
                'donation_refund_id' => $refund->id,
                'order_id' => $donation->order_id,
                'event_type' => $eventType,
                'delta' => $delta,
                'wallet_debit' => $walletDebit,
                'liability_increase' => $liabilityIncrease,
                'cumulative' => $cumulative,
            ]);

            return $refund;
        });
    }

    /**
     * Append a reversal debit entry for a refunded or charged-back donation.
     * Kept for backward compatibility; strictly prevents negative wallet balance.
     */
    public function reverseDonation(Donation $donation, string $amount, string $reason, string $suffix = 'reversal'): ?WalletLedger
    {
        $debit = $this->assertPositiveAmount($amount);
        $refKey = "donation:{$donation->id}:{$suffix}";

        return $this->inTransaction(function () use ($donation, $debit, $reason, $refKey): ?WalletLedger {
            Creator::whereKey($donation->creator_id)->lockForUpdate()->firstOrFail();

            if (WalletLedger::where('reference_key', $refKey)->exists()) {
                return null;
            }

            $credited = (string) (WalletLedger::where('creator_id', $donation->creator_id)
                ->where('reference_type', LedgerReference::Donation->value)
                ->where('reference_id', $donation->id)
                ->where('direction', LedgerDirection::Credit->value)
                ->sum('amount') ?? '0');

            $alreadyReversed = (string) (WalletLedger::where('creator_id', $donation->creator_id)
                ->where('reference_type', LedgerReference::Donation->value)
                ->where('reference_id', $donation->id)
                ->where('direction', LedgerDirection::Debit->value)
                ->sum('amount') ?? '0');

            $remaining = bcsub(bcadd($credited, '0', 2), bcadd($alreadyReversed, '0', 2), 2);
            if (bccomp($remaining, '0', 2) <= 0) {
                return null;
            }

            if (bccomp($debit, $remaining, 2) > 0) {
                $debit = $remaining;
            }

            $balance = $this->lockedBalance($donation->creator_id);
            if (bccomp($balance, '0', 2) <= 0) {
                return null;
            }

            if (bccomp($debit, $balance, 2) > 0) {
                $debit = $balance;
            }

            return WalletLedger::create([
                'creator_id' => $donation->creator_id,
                'reference_type' => LedgerReference::Donation->value,
                'reference_id' => $donation->id,
                'reference_key' => $refKey,
                'direction' => LedgerDirection::Debit->value,
                'amount' => $debit,
                'balance_after' => bcsub($balance, $debit, 2),
                'description' => "Reversal {$donation->order_id}: {$reason}",
            ]);
        });
    }

    /**
     * Atomically reserve/debit wallet funds for a payout request.
     * Payouts can ONLY draw from available wallet balance — never from liability.
     */
    public function debitPayout(PayoutRequest $payout, string $totalAmount): WalletLedger
    {
        $debit = $this->assertPositiveAmount($totalAmount);
        $refKey = "payout:{$payout->id}:debit";

        return $this->inTransaction(function () use ($payout, $debit, $refKey): WalletLedger {
            Creator::whereKey($payout->creator_id)->lockForUpdate()->firstOrFail();

            $existing = WalletLedger::where('reference_key', $refKey)->first();
            if ($existing) {
                return $existing;
            }

            $balance = $this->lockedBalance($payout->creator_id);

            if (bccomp($balance, $debit, 2) < 0) {
                throw new \DomainException('Saldo tidak mencukupi untuk penarikan ini.');
            }

            return WalletLedger::create([
                'creator_id' => $payout->creator_id,
                'reference_type' => LedgerReference::Payout->value,
                'reference_id' => $payout->id,
                'reference_key' => $refKey,
                'direction' => LedgerDirection::Debit->value,
                'amount' => $debit,
                'balance_after' => bcsub($balance, $debit, 2),
                'description' => "Payout #{$payout->id} ({$payout->bank_code})",
            ]);
        });
    }

    /**
     * Atomically refund a previously debited payout when rejected.
     * Does NOT reduce or erase any creator liability.
     */
    public function refundPayout(PayoutRequest $payout, string $totalAmount, string $reason): ?WalletLedger
    {
        $credit = $this->assertPositiveAmount($totalAmount);
        $refKey = "payout:{$payout->id}:refund";

        return $this->inTransaction(function () use ($payout, $credit, $reason, $refKey): ?WalletLedger {
            Creator::whereKey($payout->creator_id)->lockForUpdate()->firstOrFail();

            if (WalletLedger::where('reference_key', $refKey)->exists()) {
                return null;
            }

            $hasDebit = WalletLedger::where('reference_key', "payout:{$payout->id}:debit")->exists();
            if (! $hasDebit) {
                return null;
            }

            $balance = $this->lockedBalance($payout->creator_id);

            return WalletLedger::create([
                'creator_id' => $payout->creator_id,
                'reference_type' => LedgerReference::Payout->value,
                'reference_id' => $payout->id,
                'reference_key' => $refKey,
                'direction' => LedgerDirection::Credit->value,
                'amount' => $credit,
                'balance_after' => bcadd($balance, $credit, 2),
                'description' => "Pengembalian payout #{$payout->id}: {$reason}",
            ]);
        });
    }

    /**
     * Record a manual wallet adjustment with its own unique WalletAdjustment record ID.
     */
    public function recordAdjustment(
        Creator $creator,
        LedgerDirection $direction,
        string $amount,
        string $referenceKey,
        string $description,
        ?User $createdBy = null,
    ): WalletLedger {
        $normalized = $this->assertPositiveAmount($amount);
        $key = trim($referenceKey);
        if ($key === '' || mb_strlen($key) > 100) {
            throw new \InvalidArgumentException('reference_key adjustment wajib diisi (maks 100 karakter).');
        }

        $reason = trim($description);
        if ($reason === '') {
            throw new \InvalidArgumentException('Alasan adjustment wajib diisi.');
        }
        $reason = mb_substr($reason, 0, 255);

        return $this->inTransaction(function () use ($creator, $direction, $normalized, $key, $reason, $createdBy): WalletLedger {
            Creator::whereKey($creator->id)->lockForUpdate()->firstOrFail();

            $existing = WalletLedger::where('reference_key', $key)->first();
            if ($existing) {
                if (
                    $existing->creator_id !== $creator->id
                    || $existing->direction !== $direction
                    || bccomp((string) $existing->amount, $normalized, 2) !== 0
                ) {
                    throw new \DomainException('reference_key adjustment sudah digunakan untuk transaksi berbeda.');
                }

                return $existing;
            }

            $balance = $this->lockedBalance($creator->id);
            $after = $direction === LedgerDirection::Credit
                ? bcadd($balance, $normalized, 2)
                : bcsub($balance, $normalized, 2);

            if ($direction === LedgerDirection::Debit && bccomp($after, '0', 2) < 0) {
                throw new \DomainException('Saldo tidak mencukupi untuk penyesuaian debit.');
            }

            $adjustment = WalletAdjustment::create([
                'creator_id' => $creator->id,
                'direction' => $direction->value,
                'amount' => $normalized,
                'reason' => $reason,
                'reference_key' => $key,
                'created_by' => $createdBy?->id,
            ]);

            $ledger = WalletLedger::create([
                'creator_id' => $creator->id,
                'reference_type' => LedgerReference::Adjustment->value,
                'reference_id' => $adjustment->id,
                'reference_key' => $key,
                'direction' => $direction->value,
                'amount' => $normalized,
                'balance_after' => $after,
                'description' => $reason,
            ]);

            Log::info('wallet.adjustment', [
                'creator_id' => $creator->id,
                'adjustment_id' => $adjustment->id,
                'wallet_ledger_id' => $ledger->id,
                'direction' => $direction->value,
                'amount' => $normalized,
                'balance_after' => $after,
                'reference_key' => $key,
                'created_by' => $createdBy?->id,
            ]);

            return $ledger;
        });
    }

    /**
     * Reuse the caller's active transaction when present to avoid unexpected nested savepoints,
     * otherwise wrap in a transaction with retry so lockForUpdate() is always guaranteed active.
     */
    private function inTransaction(callable $callback): mixed
    {
        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        return DB::transaction($callback, 3);
    }

    private function lockedBalance(int $creatorId): string
    {
        $latest = WalletLedger::where('creator_id', $creatorId)
            ->latest('id')
            ->lockForUpdate()
            ->value('balance_after');

        return bcadd((string) ($latest ?? '0'), '0', 2);
    }

    private function lockedLiability(int $creatorId): string
    {
        $latest = LiabilityLedger::where('creator_id', $creatorId)
            ->latest('id')
            ->lockForUpdate()
            ->value('liability_after');

        return bcadd((string) ($latest ?? '0'), '0', 2);
    }

    private function assertPositiveAmount(string $amount): string
    {
        $clean = trim($amount);
        if (! preg_match('/^\d+(\.\d{1,6})?$/', $clean)) {
            throw new \InvalidArgumentException('Format nominal ledger tidak valid.');
        }

        $normalized = bcadd($clean, '0', 2);
        if (bccomp($normalized, '0', 2) <= 0) {
            throw new \InvalidArgumentException('Nominal ledger harus lebih besar dari 0.');
        }

        return $normalized;
    }
}
