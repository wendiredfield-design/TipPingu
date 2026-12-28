<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\Donation;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CreateDonation
{
    public function __construct(private PaymentGateway $gateway) {}

    public function handle(array $data, ?string $idempotencyKey = null): Donation
    {
        $creator = Creator::where('username', $data['username'])->firstOrFail();
        $requested = (int) $data['amount'];

        if ($requested <= 0) {
            throw new \InvalidArgumentException('Nominal donasi harus lebih dari 0.');
        }

        $mdrRate = (string) config('donation.mdr_rate', '0.007');
        if (! is_numeric($mdrRate) || bccomp($mdrRate, '0', 6) < 0 || bccomp($mdrRate, '0.5', 6) >= 0) {
            throw new \RuntimeException('Konfigurasi QRIS_MDR_RATE tidak valid.');
        }

        $execute = function () use ($creator, $data, $requested, $mdrRate, $idempotencyKey): Donation {
            if ($idempotencyKey !== null) {
                $existing = Donation::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    if ($existing->creator_id !== $creator->id || bccomp((string) $existing->requested_amount, (string) $requested, 2) !== 0) {
                        abort(409, 'Idempotency-Key sudah digunakan untuk transaksi lain.');
                    }

                    return $existing;
                }
            }

            $gross = $requested;
            if ($creator->fee_bearer->value === 'donor') {
                $exact = bcdiv((string) $requested, bcsub('1', $mdrRate, 6), 6);
                $gross = (int) $exact + (bccomp($exact, (string) (int) $exact, 6) > 0 ? 1 : 0);
            }

            $estimatedFee = bcadd(bcmul((string) $gross, $mdrRate, 6), '0.005', 2);
            $estimatedNet = bcsub((string) $gross, $estimatedFee, 2);

            $words = BlockedWord::whereNull('creator_id')
                ->orWhere('creator_id', $creator->id)
                ->pluck('word');

            $donorName = $this->clean($data['donor_name'], $words->all());
            if ($donorName === '') {
                $donorName = 'Anonim';
            }

            $expiryMinutes = max(5, min(1440, (int) config('donation.expiry_minutes', 15)));

            $donation = $creator->donations()->make([
                'order_id' => (string) Str::ulid(),
                'idempotency_key' => $idempotencyKey,
                'payment_type' => 'qris',
                'currency' => (string) config('donation.currency', 'IDR'),
                'donor_name' => mb_substr($donorName, 0, 50),
                'requested_amount' => bcadd((string) $requested, '0', 2),
                'gross_amount' => bcadd((string) $gross, '0', 2),
                'fee_bearer' => $creator->fee_bearer->value,
                'message' => $this->clean((string) ($data['message'] ?? ''), $words->all()),
                'expires_at' => now()->addMinutes($expiryMinutes),
            ]);
            $donation->forceFill([
                'fee_amount' => $estimatedFee,
                'net_amount' => $estimatedNet,
                'mdr_rate' => bcadd($mdrRate, '0', 6),
                'status' => 'pending',
            ])->save();

            try {
                $charge = $this->gateway->charge($donation->order_id, $gross);
            } catch (\Throwable $e) {
                $donation->forceFill(['status' => 'failed'])->save();
                report($e);
                abort(502, 'Pembayaran sedang bermasalah, silakan coba lagi.');
            }

            $donation->update([
                'midtrans_transaction_id' => $charge['transaction_id'],
                'payment_type' => $charge['payment_type'] ?? 'qris',
                'payment_url_or_qr' => $charge['qr_url'],
            ]);

            return $donation->fresh();
        };

        if ($idempotencyKey === null) {
            return $execute();
        }

        return Cache::lock("donation:idem:{$idempotencyKey}", 10)->block(5, $execute);
    }

    public static function estimateFee(Creator $creator, int $requestedAmount): array
    {
        $mdrRate = (string) config('donation.mdr_rate', '0.007');
        $gross = $requestedAmount;

        if ($creator->fee_bearer->value === 'donor') {
            $exact = bcdiv((string) $requestedAmount, bcsub('1', $mdrRate, 6), 6);
            $gross = (int) $exact + (bccomp($exact, (string) (int) $exact, 6) > 0 ? 1 : 0);
        }

        $fee = bcadd(bcmul((string) $gross, $mdrRate, 6), '0.005', 2);
        $net = bcsub((string) $gross, $fee, 2);

        return [
            'requested_amount' => $requestedAmount,
            'gross_amount' => $gross,
            'fee_amount' => $fee,
            'net_amount' => $net,
            'mdr_rate' => $mdrRate,
            'fee_bearer' => $creator->fee_bearer->value,
        ];
    }

    private function clean(string $text, array $words): string
    {
        $text = strip_tags($text);
        $text = BlockedWord::normalizeText($text);
        $text = preg_replace('/(.)\1{4,}/u', '$1$1$1', $text) ?? '';

        foreach ($words as $word) {
            $normalized = BlockedWord::normalizeWord((string) $word);
            if ($normalized === '') {
                continue;
            }

            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($normalized, '/').'(?![\p{L}\p{N}])/iu';
            $text = preg_replace($pattern, '***', $text) ?? $text;
        }

        return trim($text);
    }
}
