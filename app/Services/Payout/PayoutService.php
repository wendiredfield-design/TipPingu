<?php

declare(strict_types=1);

namespace App\Services\Payout;

use App\Enums\PayoutStatus;
use App\Models\Creator;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayoutService
{
    public function __construct(private WalletService $wallet) {}

    public function request(Creator $creator, array $data, ?string $idempotencyKey = null): PayoutRequest
    {
        $bankCode = strtolower(trim((string) $data['bank_code']));
        $allowedBanks = config('donation.banks', []);
        if (! array_key_exists($bankCode, $allowedBanks)) {
            throw new \InvalidArgumentException('Kode bank/e-wallet tidak didukung.');
        }

        $accountNumber = preg_replace('/\D+/', '', (string) $data['account_number']);
        if (! preg_match('/^\d{8,20}$/', $accountNumber)) {
            throw new \InvalidArgumentException('Nomor rekening harus terdiri dari 8-20 digit angka.');
        }

        $amount = bcadd((string) $data['amount'], '0', 2);
        $minPayout = bcadd((string) config('donation.min_payout', 50_000), '0', 2);
        if (bccomp($amount, $minPayout, 2) < 0) {
            throw new \InvalidArgumentException('Minimal penarikan adalah Rp'.number_format((float) $minPayout, 0, ',', '.').'.');
        }

        $adminFee = bcadd((string) config('donation.payout_admin_fee', '2500.00'), '0', 2);
        $totalDebit = bcadd($amount, $adminFee, 2);

        $create = function () use ($creator, $data, $bankCode, $accountNumber, $amount, $adminFee, $totalDebit, $idempotencyKey): PayoutRequest {
            if ($idempotencyKey !== null) {
                $existing = PayoutRequest::where('creator_id', $creator->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $this->assertSameIdempotencyPayload($existing, $amount, $bankCode, $accountNumber);
                }
            }

            try {
                return DB::transaction(function () use ($creator, $data, $bankCode, $accountNumber, $amount, $adminFee, $totalDebit, $idempotencyKey): PayoutRequest {
                    Creator::whereKey($creator->id)->lockForUpdate()->firstOrFail();

                    $balance = $this->wallet->getLockedBalance($creator);
                    if (bccomp($balance, $totalDebit, 2) < 0) {
                        throw new \DomainException('Saldo tidak mencukupi (termasuk biaya admin Rp'.number_format((float) $adminFee, 0, ',', '.').').');
                    }

                    $autoProcess = (bool) ($creator->auto_payout_enabled ?? false)
                        && ! empty($creator->default_bank_code)
                        && ! empty($creator->default_account_number);

                    $payout = $creator->payoutRequests()->make([
                        'idempotency_key' => $idempotencyKey,
                        'amount' => $amount,
                        'admin_fee' => $adminFee,
                        'bank_code' => $bankCode,
                        'account_number' => $accountNumber,
                        'account_holder' => trim(strip_tags((string) $data['account_holder'])),
                    ]);
                    $payout->forceFill([
                        'status' => $autoProcess ? PayoutStatus::Paid->value : PayoutStatus::Requested->value,
                        'transfer_reference' => $autoProcess ? 'AUTO-'.strtoupper(substr(bin2hex(random_bytes(6)), 0, 12)) : null,
                        'processed_at' => $autoProcess ? now() : null,
                    ])->save();

                    $this->wallet->debitPayout($payout, $totalDebit);

                    Log::info($autoProcess ? 'payout.auto_paid' : 'payout.requested', [
                        'payout_id' => $payout->id,
                        'creator_id' => $creator->id,
                        'amount' => $amount,
                        'admin_fee' => $adminFee,
                        'bank_code' => $bankCode,
                        'account_last4' => substr($accountNumber, -4),
                    ]);

                    return $payout;
                }, 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($idempotencyKey === null) {
                    throw $e;
                }

                $existing = PayoutRequest::where('creator_id', $creator->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if (! $existing) {
                    throw new \DomainException('Permintaan payout sedang diproses, silakan coba lagi.');
                }

                return $this->assertSameIdempotencyPayload($existing, $amount, $bankCode, $accountNumber);
            }
        };

        if ($idempotencyKey === null) {
            return $create();
        }

        return Cache::lock("payout:idem:{$creator->id}:{$idempotencyKey}", 10)->block(5, $create);
    }

    public function approve(PayoutRequest $payout, User $admin): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $admin): PayoutRequest {
            $locked = PayoutRequest::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PayoutStatus::Requested) {
                throw new \DomainException('Hanya payout berstatus requested yang dapat disetujui.');
            }

            $this->assertAdminNotCreator($locked, $admin);

            $locked->forceFill([
                'status' => PayoutStatus::Approved->value,
                'reviewed_by' => $admin->id,
                'processed_at' => now(),
            ])->save();

            return $locked->fresh();
        }, 3);
    }

    public function markPaid(PayoutRequest $payout, User $admin, string $transferReference): PayoutRequest
    {
        $ref = trim($transferReference);
        if ($ref === '') {
            throw new \InvalidArgumentException('Referensi transfer wajib diisi.');
        }

        return DB::transaction(function () use ($payout, $admin, $ref): PayoutRequest {
            $locked = PayoutRequest::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PayoutStatus::Approved) {
                throw new \DomainException('Hanya payout berstatus approved yang dapat ditandai paid.');
            }

            $this->assertAdminNotCreator($locked, $admin);

            $locked->forceFill([
                'status' => PayoutStatus::Paid->value,
                'reviewed_by' => $admin->id,
                'transfer_reference' => $ref,
                'processed_at' => now(),
            ])->save();

            return $locked->fresh();
        }, 3);
    }

    public function reject(PayoutRequest $payout, User $admin, string $reason): PayoutRequest
    {
        $cleanReason = trim(strip_tags($reason)) ?: 'Ditolak oleh admin';

        return DB::transaction(function () use ($payout, $admin, $cleanReason): PayoutRequest {
            $locked = PayoutRequest::whereKey($payout->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PayoutStatus::Requested, PayoutStatus::Approved], true)) {
                throw new \DomainException('Payout tidak dapat ditolak dari status saat ini.');
            }

            $this->assertAdminNotCreator($locked, $admin);

            $totalDebit = bcadd((string) $locked->amount, (string) $locked->admin_fee, 2);
            $this->wallet->refundPayout($locked, $totalDebit, $cleanReason);

            $locked->forceFill([
                'status' => PayoutStatus::Rejected->value,
                'reviewed_by' => $admin->id,
                'rejection_reason' => mb_substr($cleanReason, 0, 255),
                'processed_at' => now(),
            ])->save();

            return $locked->fresh();
        }, 3);
    }

    private function assertAdminNotCreator(PayoutRequest $payout, User $admin): void
    {
        $creator = $payout->creator ?? Creator::find($payout->creator_id);
        if ($creator !== null && (int) $creator->user_id === (int) $admin->id) {
            throw new \DomainException('Admin tidak dapat memproses payout miliknya sendiri.');
        }
    }

    private function assertSameIdempotencyPayload(PayoutRequest $existing, string $amount, string $bankCode, string $accountNumber): PayoutRequest
    {
        if (
            bccomp((string) $existing->amount, $amount, 2) !== 0
            || $existing->bank_code !== $bankCode
            || $existing->account_number !== $accountNumber
        ) {
            throw new \DomainException('Idempotency-Key sudah digunakan untuk pengajuan payout yang berbeda.');
        }

        return $existing;
    }
}
