<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    protected $fillable = [
        'uuid',
        'owner_type',
        'owner_id',
        'uploaded_by_user_id',
        'creator_id',
        'kind',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'extension',
        'size_bytes',
        'duration_seconds',
        'sha256',
    ];

    protected $hidden = [
        'disk',
        'path',
        'sha256',
    ];

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset): void {
            $asset->uuid ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function signedUrl(int $ttlMinutes = 30): string
    {
        return URL::temporarySignedRoute(
            'media.show',
            now()->addMinutes(max(1, min(1440, $ttlMinutes))),
            ['media' => $this->uuid],
        );
    }

    public function toPublicArray(int $ttlMinutes = 30): array
    {
        return [
            'uuid' => $this->uuid,
            'kind' => $this->kind,
            'url' => $this->signedUrl($ttlMinutes),
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size_bytes' => (int) $this->size_bytes,
            'duration_seconds' => $this->duration_seconds,
        ];
    }
}
