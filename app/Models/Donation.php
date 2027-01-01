<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\FeeBearer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Donation extends Model
{
    protected $fillable = [
        'creator_id',
        'order_id',
        'idempotency_key',
        'midtrans_transaction_id',
        'payment_type',
        'currency',
        'donor_name',
        'requested_amount',
        'gross_amount',
        'fee_bearer',
        'message',
        'media_type',
        'video_url',
        'video_provider',
        'video_embed_url',
        'video_start_seconds',
        'media_asset_id',
        'payment_url_or_qr',
        'payment_details',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'video_start_seconds' => 'integer',
            'play_duration_seconds' => 'integer',
            'fee_bearer' => FeeBearer::class,
            'mdr_rate' => 'decimal:6',
            'status' => DonationStatus::class,
            'payment_details' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function overlayQueue(): HasOne
    {
        return $this->hasOne(OverlayQueue::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(DonationRefund::class);
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function formattedMedia(int $ttlMinutes = 60): array
    {
        $mediaType = $this->media_type ?: 'text';

        return [
            'type' => $mediaType,
            'video_url' => $this->video_url,
            'video_provider' => $this->video_provider,
            'video_embed_url' => $this->video_embed_url,
            'video_start_seconds' => (int) ($this->video_start_seconds ?? 0),
            'audio' => $this->mediaAsset?->toPublicArray($ttlMinutes),
        ];
    }
}
