<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerDirection;
use App\Enums\LedgerReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletLedger extends Model
{
    protected $fillable = [
        'creator_id',
        'reference_type',
        'reference_id',
        'reference_key',
        'direction',
        'amount',
        'balance_after',
        'description',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Wallet ledger is append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Wallet ledger is append-only and cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'reference_type' => LedgerReference::class,
            'direction' => LedgerDirection::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }
}
