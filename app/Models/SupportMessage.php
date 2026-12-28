<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    protected $fillable = [
        'support_ticket_id',
        'sender_user_id',
        'sender_role',
        'message_type',
        'body',
        'video_url',
        'video_provider',
        'video_embed_url',
        'media_asset_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function toFormattedArray(): array
    {
        return [
            'id' => $this->id,
            'support_ticket_id' => $this->support_ticket_id,
            'sender_user_id' => $this->sender_user_id,
            'sender_name' => $this->sender?->name ?? ($this->sender_role === 'admin' ? 'Admin Supportku' : 'Pengguna'),
            'sender_role' => $this->sender_role,
            'message_type' => $this->message_type,
            'body' => $this->body,
            'video_url' => $this->video_url,
            'video_provider' => $this->video_provider,
            'video_embed_url' => $this->video_embed_url,
            'media' => $this->mediaAsset?->toPublicArray(60),
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
