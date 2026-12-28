<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedWord extends Model
{
    protected $fillable = ['creator_id', 'word'];

    protected static function booted(): void
    {
        static::saving(function (BlockedWord $model): void {
            $model->scope_key = (int) ($model->creator_id ?? 0);
            $model->word = self::normalizeWord((string) $model->word);

            if ($model->word === '') {
                throw new \InvalidArgumentException('Kata yang diblokir tidak boleh kosong.');
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    /**
     * Normalize user/donor text by removing invisible zero-width & control chars
     * and applying Unicode NFKC normalization when ext-intl Normalizer is available.
     */
    public static function normalizeText(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KC);
            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        // Remove zero-width, soft-hyphen, BOM, word joiner, and bidi override chars
        $text = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        // Remove ASCII control characters (keep tab/newline/space safe)
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;

        return $text;
    }

    public static function normalizeWord(string $word): string
    {
        $clean = trim(self::normalizeText($word));
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        return mb_strtolower($clean, 'UTF-8');
    }
}
