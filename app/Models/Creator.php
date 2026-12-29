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
    protected $fillable = [
        'user_id',
        'username',
        'display_name',
        'min_amount',
        'max_message_length',
        'tts_enabled',
        'fee_bearer',
        'overlay_enabled',
        'video_share_enabled',
        'music_share_enabled',
        'video_min_amount',
        'music_min_amount',
        'video_volume',
        'music_volume',
        'media_rate_amount',
        'media_rate_seconds',
        'media_min_seconds',
        'media_max_seconds',
        'media_blacklist_terms',
        'media_blacklist_video_ids',
    ];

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
            'overlay_enabled' => 'boolean',
            'video_share_enabled' => 'boolean',
            'music_share_enabled' => 'boolean',
            'video_min_amount' => 'integer',
            'music_min_amount' => 'integer',
            'video_volume' => 'integer',
            'music_volume' => 'integer',
            'media_rate_amount' => 'integer',
            'media_rate_seconds' => 'integer',
            'media_min_seconds' => 'integer',
            'media_max_seconds' => 'integer',
            'media_blacklist_terms' => 'array',
            'media_blacklist_video_ids' => 'array',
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
