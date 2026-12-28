<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    public const CATEGORIES = ['umum', 'pembayaran', 'payout', 'teknis', 'akun'];

    public const PRIORITIES = ['low', 'normal', 'high'];

    protected $fillable = [
        'ticket_code',
        'user_id',
        'subject',
        'category',
        'status',
        'priority',
        'assigned_admin_id',
        'last_message_at',
        'closed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (SupportTicket $ticket): void {
            if (! $ticket->ticket_code) {
                $ticket->ticket_code = 'SK-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
            }
            $ticket->last_message_at ??= now();
        });
    }

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(SupportMessage::class)->latestOfMany();
    }
}
