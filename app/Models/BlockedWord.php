<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedWord extends Model
{
    protected $fillable = ['creator_id', 'word'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }
}
