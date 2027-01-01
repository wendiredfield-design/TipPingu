<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FeeBearer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class Creator extends Model
{
    protected $fillable = [
        'user_id',
        'username',
        'display_name',
        'avatar_path',
        'min_amount',
        'mediashare_rate_per_second',
        'mediashare_enabled',
        'mediashare_min_amount',
        'mediashare_max_duration_seconds',
        'music_price',
        'music_enabled',
        'music_max_duration_seconds',
        'max_message_length',
        'tts_enabled',
        'tts_settings',
        'alert_control_state',
        'fee_bearer',
        'default_bank_code',
        'default_account_number',
        'default_account_holder',
        'auto_payout_enabled',
    ];

    protected $hidden = ['overlay_token', 'overlay_token_hash', 'overlay_token_encrypted'];

    public const DEFAULT_OVERLAY_SETTINGS = [
        'enabled' => true,
        'alert_duration' => 12,
        'minimum_amount' => 1000,
        'position' => 'center',
        'font_family' => 'sans',
        'text_size' => 28,
        'accent_color' => '#E32636',
        'theme' => 'metallic',
        'show_name' => true,
        'show_amount' => true,
        'show_message' => true,
        'sound_enabled' => true,
        'animation' => 'slide',
        'volume' => 70,
    ];

    public const DEFAULT_TTS_SETTINGS = [
        'provider' => 'auto', // auto | azure | elevenlabs | google_cloud | google_translate | browser
        'voice_gender' => 'female', // female | male
        'voice_name' => '',
        'language' => 'id-ID',
        'rate' => 0.96,
        'pitch' => 0.0,
        'volume' => 85,
        'max_length' => 200,
        'play_order' => 'tts_first', // tts_first | media_first
    ];

    public const DEFAULT_ALERT_CONTROL_STATE = [
        'paused' => false,
        'muted' => false,
        'stopped' => false,
        'autoplay' => true,
        'video_enabled' => true,
        'audio_enabled' => true,
        'image_enabled' => true,
        'social_enabled' => true,
        'max_media_duration' => 180,
        'show_without_message' => true,
        'show_with_message' => true,
        'filter_media_types' => ['text', 'video_link', 'music', 'voice_note', 'audio', 'image', 'video_upload', 'link'],
        'filter_min_amount' => 1000,
        'filter_max_amount' => 10000000,
    ];

    protected static function booted(): void
    {
        static::creating(function (Creator $creator): void {
            if (empty($creator->attributes['overlay_token_hash'])) {
                $creator->overlay_token = bin2hex(random_bytes(32));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'overlay_settings' => 'array',
            'tts_settings' => 'array',
            'alert_control_state' => 'array',
            'min_amount' => 'decimal:2',
            'mediashare_rate_per_second' => 'integer',
            'mediashare_enabled' => 'boolean',
            'mediashare_min_amount' => 'integer',
            'mediashare_max_duration_seconds' => 'integer',
            'music_price' => 'integer',
            'music_enabled' => 'boolean',
            'music_max_duration_seconds' => 'integer',
            'max_message_length' => 'integer',
            'tts_enabled' => 'boolean',
            'fee_bearer' => FeeBearer::class,
            'auto_payout_enabled' => 'boolean',
        ];
    }

    public function getOverlayTokenAttribute(): ?string
    {
        $encrypted = $this->attributes['overlay_token_encrypted'] ?? null;
        if (is_string($encrypted) && $encrypted !== '') {
            return Crypt::decryptString($encrypted);
        }

        $legacyToken = $this->attributes['overlay_token'] ?? null;

        return is_string($legacyToken) ? $legacyToken : null;
    }

    public function setOverlayTokenAttribute(string $token): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            throw new \InvalidArgumentException('Token overlay harus berupa token acak 256-bit.');
        }

        $this->attributes['overlay_token'] = (string) Str::uuid();
        $this->attributes['overlay_token_hash'] = hash('sha256', $token);
        $this->attributes['overlay_token_encrypted'] = Crypt::encryptString($token);
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function overlaySettings(): array
    {
        $stored = $this->overlay_settings;
        $stored = is_array($stored) ? array_intersect_key($stored, self::DEFAULT_OVERLAY_SETTINGS) : [];

        return array_replace(self::DEFAULT_OVERLAY_SETTINGS, $stored);
    }

    /**
     * @return array<string, int|float|string>
     */
    public function ttsSettings(): array
    {
        $stored = $this->tts_settings;
        $stored = is_array($stored) ? array_intersect_key($stored, self::DEFAULT_TTS_SETTINGS) : [];

        return array_replace(self::DEFAULT_TTS_SETTINGS, $stored);
    }

    /**
     * @return array<string, mixed>
     */
    public function alertControlState(): array
    {
        $stored = $this->alert_control_state;
        $stored = is_array($stored) ? array_intersect_key($stored, self::DEFAULT_ALERT_CONTROL_STATE) : [];

        return array_replace(self::DEFAULT_ALERT_CONTROL_STATE, $stored);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        $path = $this->avatar_path;
        if (! is_string($path) || $path === '') {
            $userPath = $this->user?->profile_photo_path;
            if (is_string($userPath) && $userPath !== '') {
                return '/storage/'.ltrim($userPath, '/');
            }

            return null;
        }

        return '/storage/'.ltrim($path, '/');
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
