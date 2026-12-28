<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletAdjustment extends Model
{
    protected $fillable = [
        'creator_id',
        'direction',
        'amount',
        'reason',
        'reference_key',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Wallet adjustment is append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Wallet adjustment is append-only and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'direction' => LedgerDirection::class,
            'amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
