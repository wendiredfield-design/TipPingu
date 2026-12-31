<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OverlayState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OverlayQueue extends Model
{
    protected $fillable = ['creator_id', 'donation_id', 'state', 'priority', 'is_held', 'played_at'];

    protected static function booted(): void
    {
        static::creating(function (OverlayQueue $queue): void {
            $queue->public_id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'state' => OverlayState::class,
            'priority' => 'integer',
            'is_held' => 'boolean',
            'played_at' => 'datetime',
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
}
