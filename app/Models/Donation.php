<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Donation extends Model
{
    protected $fillable = ['creator_id', 'order_id', 'midtrans_transaction_id', 'payment_type', 'donor_name', 'gross_amount', 'fee_amount', 'net_amount', 'message', 'status', 'payment_url_or_qr', 'expires_at', 'paid_at'];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'status' => DonationStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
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
}
