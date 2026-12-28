<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationRefund extends Model
{
    protected $fillable = [
        'donation_id',
        'creator_id',
        'event_type',
        'external_key',
        'amount',
        'cumulative_amount',
        'wallet_ledger_id',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Donation refund record is append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Donation refund record is append-only and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'cumulative_amount' => 'decimal:2',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }
}
