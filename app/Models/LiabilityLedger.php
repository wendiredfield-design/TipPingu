<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiabilityLedger extends Model
{
    protected $fillable = [
        'creator_id',
        'donation_id',
        'donation_refund_id',
        'reference_type',
        'reference_key',
        'direction',
        'amount',
        'liability_after',
        'description',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Liability ledger is append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Liability ledger is append-only and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'liability_after' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function donationRefund(): BelongsTo
    {
        return $this->belongsTo(DonationRefund::class);
    }
}
