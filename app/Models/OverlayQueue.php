<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OverlayState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverlayQueue extends Model
{
    protected $fillable = ['creator_id', 'donation_id', 'state', 'played_at', 'media_play_duration_seconds'];

    protected function casts(): array
    {
        return [
            'state' => OverlayState::class,
            'played_at' => 'datetime',
            'media_play_duration_seconds' => 'integer',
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
