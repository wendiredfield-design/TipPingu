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
        'fee_amount',
        'net_amount',
        'refund_amount',
        'fee_bearer',
        'mdr_rate',
        'message',
        'status',
        'fraud_status',
        'payment_url_or_qr',
        'expires_at',
        'paid_at',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'fee_bearer' => FeeBearer::class,
            'mdr_rate' => 'decimal:6',
            'status' => DonationStatus::class,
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
}
