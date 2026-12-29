<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\MediaAsset;
use App\Services\Media\MediaPlaybackDuration;
use App\Services\Media\MediaUploadService;
use App\Services\Media\VideoLinkService;
use App\Services\Media\YouTubeApiException;
use App\Services\Media\YouTubeDataService;
use App\Services\Media\YouTubeQuotaExceededException;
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
        private YouTubeDataService $youtube,
        private MediaPlaybackDuration $mediaDuration,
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
            if ($idempotencyKey !== null) {
                $existing = Donation::with('mediaAsset')->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    if (
                        $existing->creator_id !== $creator->id
                        || bccomp((string) $existing->requested_amount, (string) $requested, 2) !== 0
                        || ($existing->payment_details['method'] ?? 'qris') !== $paymentMethod
                    ) {
                        abort(409, 'Idempotency-Key sudah digunakan untuk transaksi lain.');
                    }

                    return $existing;
                }
            }

            $mediaType = (string) ($data['media_type'] ?? 'text');
            if (! in_array($mediaType, ['text', 'video_link', 'voice_note', 'audio'], true)) {
                $mediaType = 'text';
            }

            $videoInfo = null;
            $youtubeInfo = null;
            $mediaCategory = isset($data['media_category']) ? (string) $data['media_category'] : null;
            $videoStartSeconds = max(0, (int) ($data['video_start_seconds'] ?? 0));
            $mediaPlayDuration = null;
            if ($mediaType === 'video_link' && ! empty($data['video_url'])) {
                try {
                    $videoInfo = $this->videoLinks->parse((string) $data['video_url']);
                } catch (\InvalidArgumentException $e) {
                    abort(422, $e->getMessage());
                }

                if ($mediaCategory !== null) {
                    abort_unless(in_array($mediaCategory, ['video', 'music'], true), 422, 'Kategori media tidak valid.');
                    abort_unless($this->mediaDuration->isEnabled($creator, $mediaCategory), 422, 'Fitur media ini sedang dinonaktifkan oleh kreator.');
                    abort_unless($videoInfo['provider'] === 'youtube' && $videoInfo['embed_url'] !== null, 422, 'Fitur media share saat ini hanya menerima video YouTube.');

                    $videoId = basename((string) parse_url($videoInfo['embed_url'], PHP_URL_PATH));
                    try {
                        $youtubeInfo = $this->youtube->video($videoId);
                    } catch (YouTubeQuotaExceededException $e) {
                        abort(429, $e->getMessage());
                    } catch (YouTubeApiException $e) {
                        abort($e->reason === 'video_unavailable' ? 422 : 503, $e->getMessage());
                    }

                    if ($this->mediaDuration->isBlacklisted($creator, $youtubeInfo)) {
                        abort(422, 'Video ini tidak diizinkan oleh kreator.');
                    }
                    if ($videoStartSeconds >= $youtubeInfo['duration_seconds']) {
                        abort(422, 'Detik mulai harus berada di dalam durasi video.');
                    }

                    try {
                        $mediaPlayDuration = $this->mediaDuration->calculate($creator, $mediaCategory, $requested);
                    } catch (\InvalidArgumentException $e) {
                        abort(422, $e->getMessage());
                    }
                }
            } elseif ($mediaCategory !== null) {
                abort(422, 'Video YouTube harus dipilih sebelum donasi dibuat.');
            }

            /** @var MediaAsset|null $mediaAsset */
            $mediaAsset = null;
            if (in_array($mediaType, ['voice_note', 'audio'], true) && $audioFile !== null) {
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
            } elseif (in_array($mediaType, ['voice_note', 'audio'], true) && $audioFile === null) {
                abort(422, 'File audio atau rekaman suara wajib dilampirkan.');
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
                'payment_type' => $methodConfig['payment_type'],
                'currency' => (string) config('donation.currency', 'IDR'),
                'donor_name' => mb_substr($donorName, 0, 50),
                'requested_amount' => bcadd((string) $requested, '0', 2),
                'gross_amount' => bcadd((string) $gross, '0', 2),
                'fee_bearer' => $creator->fee_bearer->value,
                'message' => $this->clean((string) ($data['message'] ?? ''), $words->all()),
                'media_type' => $mediaType,
                'video_url' => $youtubeInfo['watch_url'] ?? $videoInfo['url'] ?? null,
                'video_provider' => $youtubeInfo !== null ? 'youtube' : ($videoInfo['provider'] ?? null),
                'video_embed_url' => $youtubeInfo['embed_url'] ?? $videoInfo['embed_url'] ?? null,
                'media_category' => $mediaCategory,
                'youtube_video_id' => $youtubeInfo['video_id'] ?? null,
                'youtube_title' => $youtubeInfo['title'] ?? null,
                'youtube_channel' => $youtubeInfo['channel'] ?? null,
                'youtube_duration_seconds' => $youtubeInfo['duration_seconds'] ?? null,
                'youtube_start_seconds' => $youtubeInfo !== null ? $videoStartSeconds : 0,
                'media_play_duration_seconds' => $mediaPlayDuration,
                'media_asset_id' => $mediaAsset?->id,
                'expires_at' => now()->addMinutes($expiryMinutes),
            ]);
            $donation->forceFill([
                'fee_amount' => $estimatedFee,
                'net_amount' => $estimatedNet,
                'mdr_rate' => bcadd($mdrRate, '0', 6),
                'status' => 'pending',
            ])->save();

            if ($mediaAsset !== null) {
                $mediaAsset->update(['owner_id' => $donation->id]);
            }

            try {
                if (($methodConfig['integration'] ?? null) === 'snap') {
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
            } catch (\Throwable $e) {
                $donation->forceFill(['status' => 'failed'])->save();
                report($e);
                abort(502, 'Pembayaran sedang bermasalah, silakan coba lagi.');
            }

            if (($methodConfig['integration'] ?? null) === 'snap') {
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
