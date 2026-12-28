<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FeeBearer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Creator extends Model
{
    protected $fillable = ['user_id', 'username', 'display_name', 'min_amount', 'max_message_length', 'tts_enabled', 'fee_bearer'];

    protected $hidden = ['overlay_token'];

    protected static function booted(): void
    {
        static::creating(function (Creator $creator): void {
            $creator->overlay_token ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_message_length' => 'integer',
            'tts_enabled' => 'boolean',
            'fee_bearer' => FeeBearer::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function walletLedgers(): HasMany
    {
        return $this->hasMany(WalletLedger::class);
    }

    public function liabilityLedgers(): HasMany
    {
        return $this->hasMany(LiabilityLedger::class);
    }

    public function walletAdjustments(): HasMany
    {
        return $this->hasMany(WalletAdjustment::class);
    }

    public function overlayQueues(): HasMany
    {
        return $this->hasMany(OverlayQueue::class);
    }

    public function blockedWords(): HasMany
    {
        return $this->hasMany(BlockedWord::class);
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }
}
