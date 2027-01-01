<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\MediaAsset;
use App\Services\DonationDiagnostics;
use App\Services\Media\MediaUploadService;
use App\Services\Media\VideoLinkService;
use App\Services\Media\YouTubeSearchService;
use App\Services\Payment\PaymentGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CreateDonation
{
    public function __construct(
        private PaymentGateway $gateway,
        private VideoLinkService $videoLinks,
        private MediaUploadService $mediaUploads,
        private DonationDiagnostics $diagnostics,
    ) {}

    public function handle(array $data, ?string $idempotencyKey = null, ?UploadedFile $audioFile = null): Donation
    {
        $creator = Creator::where('username', $data['username'])->firstOrFail();
        $requested = (int) $data['amount'];

        if ($requested <= 0) {
            throw new \InvalidArgumentException('Nominal donasi harus lebih dari 0.');
        }

        $paymentMethod = (string) ($data['payment_method'] ?? 'qris');
        $methodConfig = config("donation.payment_methods.{$paymentMethod}");
        if (! is_array($methodConfig)) {
            abort(422, 'Metode pembayaran tidak didukung.');
        }
        $mdrRate = (string) ($methodConfig['fee_rate'] ?? '0');
        if (! is_numeric($mdrRate) || bccomp($mdrRate, '0', 6) < 0 || bccomp($mdrRate, '0.5', 6) >= 0) {
            throw new \RuntimeException("Konfigurasi biaya metode {$paymentMethod} tidak valid.");
        }

        $execute = function () use ($creator, $data, $requested, $mdrRate, $paymentMethod, $methodConfig, $idempotencyKey, $audioFile): Donation {
            $retryDonation = null;
            if ($idempotencyKey !== null) {
                $existing = Donation::with('mediaAsset')->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    $storedMethod = $existing->payment_details['method'] ?? null;
                    if (
                        $existing->creator_id !== $creator->id
                        || bccomp((string) $existing->requested_amount, (string) $requested, 2) !== 0
                        || (is_string($storedMethod)
                            ? $storedMethod !== $paymentMethod
                            : $existing->payment_type !== $methodConfig['payment_type'])
                    ) {
                        abort(409, 'Idempotency-Key sudah digunakan untuk transaksi lain.');
                    }

                    if ($existing->status->value === 'failed' && empty($existing->payment_details['snap_token'])) {
                        try {
                            $this->diagnostics->record('donation.gateway.requested', [
                                'operation' => 'status_reconciliation',
                                'payment_method' => $paymentMethod,
                                'integration' => ($methodConfig['integration'] ?? null) === 'snap' ? 'snap' : 'core',
                            ]);
                            $status = $this->gateway->status($existing->order_id);
                        } catch (\Throwable) {
                            $this->diagnostics->record('donation.gateway.failed', [
                                'operation' => 'status_reconciliation',
                                'category' => 'status_unavailable',
                            ]);
                            abort(503, 'Status pembayaran sebelumnya belum dapat dipastikan. Jangan membuat pembayaran baru; silakan coba lagi sesaat.');
                        }

                        $this->diagnostics->record('donation.gateway.succeeded', [
                            'operation' => 'status_reconciliation',
                            'payment_method' => $paymentMethod,
                            'integration' => ($methodConfig['integration'] ?? null) === 'snap' ? 'snap' : 'core',
                        ]);

                        if (($status['not_found'] ?? false) !== true) {
                            abort(409, "Transaksi sebelumnya sudah tercatat di Midtrans atau statusnya belum aman untuk dicoba ulang. Periksa status pembayaran dengan Order ID {$existing->order_id}.");
                        }

                        $retryDonation = $existing;
                    } else {
                        $this->diagnostics->record('donation.gateway.skipped', ['category' => 'idempotent_replay']);

                        return $existing;
                    }
                }
            }

            $mediaType = (string) ($data['media_type'] ?? 'text');
            if (! in_array($mediaType, ['text', 'video_link', 'music', 'voice_note', 'audio', 'image', 'video_upload', 'link'], true)) {
                $mediaType = 'text';
            }

            $videoInfo = null;
            $requestedStartSeconds = in_array($mediaType, ['video_link', 'link'], true)
                ? max(0, min(86400, (int) ($data['video_start_seconds'] ?? 0)))
                : 0;
            if (in_array($mediaType, ['video_link', 'music', 'link'], true) && ! empty($data['video_url'])) {
                try {
                    $videoInfo = $this->videoLinks->parse((string) $data['video_url'], $requestedStartSeconds);
                } catch (\InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }

                if ($mediaType === 'music') {
                    if (($videoInfo['provider'] ?? null) !== 'youtube' || empty($videoInfo['embed_url'])) {
                        abort(422, 'Musik YT harus dipilih dari hasil pencarian YouTube.');
                    }
                    if (! app(YouTubeSearchService::class)->isMusicVideo((string) $data['video_url'])) {
                        abort(422, 'Link/video yang dipilih bukan kategori musik. Gunakan fitur MediaShare untuk video umum.');
                    }
                    $musicPrice = max(1000, (int) ($creator->music_price ?? 20000));
                    if ($requested !== $musicPrice) {
                        abort(422, 'Harga Musik YouTube adalah Rp'.number_format($musicPrice, 0, ',', '.').' untuk satu lagu penuh.');
                    }
                }
            } elseif ($mediaType === 'music') {
                abort(422, 'Silakan cari dan pilih lagu YouTube terlebih dahulu.');
            }

            /** @var MediaAsset|null $mediaAsset */
            $mediaAsset = null;
            if ($retryDonation === null && in_array($mediaType, ['voice_note', 'audio'], true) && $audioFile !== null) {
                try {
                    $duration = isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null;
                    $mediaAsset = $this->mediaUploads->storeAudio(
                        file: $audioFile,
                        kind: $mediaType,
                        uploadedByUserId: null,
                        creatorId: $creator->id,
                        durationSeconds: $duration,
                        ownerType: 'donation',
                    );
                } catch (\InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }
            } elseif ($retryDonation === null && $mediaType === 'image' && $audioFile !== null) {
                try {
                    $mediaAsset = $this->mediaUploads->storeImage(
                        file: $audioFile,
                        uploadedByUserId: null,
                        creatorId: $creator->id,
                        ownerType: 'donation',
                    );
                } catch (\InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }
            } elseif ($retryDonation === null && $mediaType === 'video_upload' && $audioFile !== null) {
                try {
                    $duration = isset($data['duration_seconds']) ? (int) $data['duration_seconds'] : null;
                    $mediaAsset = $this->mediaUploads->storeVideo(
                        file: $audioFile,
                        uploadedByUserId: null,
                        creatorId: $creator->id,
                        durationSeconds: $duration,
                        ownerType: 'donation',
                    );
                } catch (\InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }
            } elseif ($retryDonation === null && in_array($mediaType, ['voice_note', 'audio'], true) && $audioFile === null) {
                abort(422, 'File audio atau rekaman suara wajib dilampirkan.');
            } elseif ($retryDonation === null && in_array($mediaType, ['image', 'video_upload'], true) && $audioFile === null) {
                abort(422, 'File gambar atau video wajib dilampirkan.');
            }

            $gross = $requested;
            if ($retryDonation !== null) {
                $gross = (int) $retryDonation->gross_amount;
            } elseif ($creator->fee_bearer->value === 'donor') {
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

            if ($retryDonation !== null) {
                $donation = $retryDonation;
                $donation->forceFill([
                    'status' => 'pending',
                    'expires_at' => now()->addMinutes($expiryMinutes),
                ])->save();
            } else {
                $donation = $creator->donations()->make([
                    'order_id' => (string) Str::ulid(),
                    'idempotency_key' => $idempotencyKey,
                    'payment_type' => $methodConfig['payment_type'],
                    'currency' => (string) config('donation.currency', 'IDR'),
                    'donor_name' => mb_substr($donorName, 0, 50),
                    'requested_amount' => bcadd((string) $requested, '0', 2),
                    'gross_amount' => bcadd((string) $gross, '0', 2),
                    'fee_bearer' => $creator->fee_bearer->value,
                    'payment_details' => [
                        'method' => $paymentMethod,
                        'payment_type' => $methodConfig['payment_type'],
                    ],
                    'message' => $this->clean((string) ($data['message'] ?? ''), $words->all()),
                    'media_type' => $mediaType,
                    'video_url' => $videoInfo['url'] ?? null,
                    'video_provider' => $videoInfo['provider'] ?? null,
                    'video_embed_url' => $videoInfo['embed_url'] ?? null,
                    'video_start_seconds' => $mediaType === 'video_link' ? (int) ($videoInfo['start_seconds'] ?? $requestedStartSeconds) : 0,
                    'media_asset_id' => $mediaAsset?->id,
                    'expires_at' => now()->addMinutes($expiryMinutes),
                ]);
                $donation->forceFill([
                    'fee_amount' => $estimatedFee,
                    'net_amount' => $estimatedNet,
                    'mdr_rate' => bcadd($mdrRate, '0', 6),
                    'play_duration_seconds' => self::estimateMediaDuration($creator, $requested, $mediaType)['duration_seconds'],
                    'status' => 'pending',
                ])->save();
            }

            if ($mediaAsset !== null) {
                $mediaAsset->update(['owner_id' => $donation->id]);
            }

            $integration = ($methodConfig['integration'] ?? null) === 'snap' ? 'snap' : 'core';
            $this->diagnostics->record('donation.gateway.requested', [
                'operation' => 'create',
                'payment_method' => $paymentMethod,
                'integration' => $integration,
            ]);

            try {
                if ($integration === 'snap') {
                    $snap = $this->gateway->createSnapTransaction(
                        $donation->order_id,
                        $gross,
                        $paymentMethod,
                        $donation->donor_name,
                    );
                } else {
                    $charge = $this->gateway->charge(
                        $donation->order_id,
                        $gross,
                        $paymentMethod,
                        isset($data['card_token']) ? (string) $data['card_token'] : null,
                    );
                }
            } catch (\Throwable) {
                $this->diagnostics->record('donation.gateway.failed', [
                    'operation' => 'create',
                    'category' => 'gateway_error',
                    'payment_method' => $paymentMethod,
                    'integration' => $integration,
                ]);
                $donation->forceFill(['status' => 'failed'])->save();
                abort(502, 'Pembayaran sedang bermasalah, silakan coba lagi.');
            }

            $this->diagnostics->record('donation.gateway.succeeded', [
                'operation' => 'create',
                'payment_method' => $paymentMethod,
                'integration' => $integration,
            ]);

            if ($integration === 'snap') {
                $donation->update([
                    'expires_at' => now()->addSeconds((int) $methodConfig['expiry_seconds']),
                    'payment_details' => [
                        'method' => $paymentMethod,
                        'payment_type' => $methodConfig['payment_type'],
                        'snap_token' => $snap['token'],
                        'redirect_url' => $snap['redirect_url'],
                    ],
                ]);
            } else {
                $donation->update([
                    'midtrans_transaction_id' => $charge['transaction_id'],
                    'payment_type' => $charge['payment_type'] ?? 'qris',
                    'payment_url_or_qr' => $charge['qr_url'],
                    'payment_details' => $charge['details'] ?? ['method' => $paymentMethod],
                ]);
            }

            return $donation->fresh(['mediaAsset']);
        };

        if ($idempotencyKey === null) {
            return $execute();
        }

        return Cache::lock("donation:idem:{$idempotencyKey}", 10)->block(5, $execute);
    }

    public static function estimateFee(Creator $creator, int $requestedAmount, string $paymentMethod = 'qris'): array
    {
        $methodConfig = config("donation.payment_methods.{$paymentMethod}");
        abort_unless(is_array($methodConfig), 422, 'Metode pembayaran tidak didukung.');
        $mdrRate = (string) ($methodConfig['fee_rate'] ?? '0');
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
            'fee_configured' => array_key_exists('fee_rate', $methodConfig),
            'payment_method' => $paymentMethod,
            'fee_bearer' => $creator->fee_bearer->value,
        ];
    }

    /**
     * Compute approved media play duration strictly from requested_amount (excluding Midtrans fees)
     * and creator pricing configuration, preventing frontend duration tampering.
     *
     * @return array{duration_seconds: int, raw_seconds: int, rate_per_second: int, max_duration_seconds: int, min_amount: int, is_capped: bool, meets_minimum: bool}
     */
    public static function estimateMediaDuration(Creator $creator, int $requestedAmount, string $mediaType = 'video_link'): array
    {
        if ($mediaType === 'music') {
            $maxDur = max(30, min(1200, (int) ($creator->music_max_duration_seconds ?? 360)));
            $minAmt = max(1000, (int) ($creator->music_price ?? 20000));

            return [
                'duration_seconds' => $maxDur,
                'raw_seconds' => $maxDur,
                'rate_per_second' => 0,
                'max_duration_seconds' => $maxDur,
                'min_amount' => $minAmt,
                'is_capped' => false,
                'meets_minimum' => $requestedAmount >= $minAmt,
            ];
        }

        if (! in_array($mediaType, ['video_link', 'voice_note', 'audio', 'image', 'video_upload', 'link'], true)) {
            return [
                'duration_seconds' => 0,
                'raw_seconds' => 0,
                'rate_per_second' => 0,
                'max_duration_seconds' => 0,
                'min_amount' => (int) ($creator->min_amount ?? 1000),
                'is_capped' => false,
                'meets_minimum' => true,
            ];
        }

        $rate = max(1, (int) ($creator->mediashare_rate_per_second ?? 56));
        $technicalCeiling = max(60, (int) config('donation.mediashare_technical_max_seconds', 3600));
        $minAmt = max(100, (int) ($creator->mediashare_min_amount ?? 100));
        $rawSeconds = (int) floor(max(0, $requestedAmount) / $rate);
        $capped = min($technicalCeiling, $rawSeconds);
        $approved = max(1, $capped);

        return [
            'duration_seconds' => $approved,
            'raw_seconds' => $rawSeconds,
            'rate_per_second' => $rate,
            'max_duration_seconds' => $technicalCeiling,
            'min_amount' => $minAmt,
            'is_capped' => $rawSeconds > $technicalCeiling,
            'meets_minimum' => $requestedAmount >= $minAmt && $rawSeconds >= 1,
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
