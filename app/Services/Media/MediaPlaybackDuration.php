<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Creator;
use InvalidArgumentException;

class MediaPlaybackDuration
{
    public function isEnabled(Creator $creator, string $category): bool
    {
        return (bool) ($category === 'music' ? $creator->music_share_enabled : $creator->video_share_enabled);
    }

    /**
     * @param  array{video_id: string, title: string, channel: string, watch_url: string}  $video
     */
    public function isBlacklisted(Creator $creator, array $video, string $searchText = ''): bool
    {
        $blockedIds = $creator->media_blacklist_video_ids ?? [];
        if (in_array($video['video_id'], $blockedIds, true)) {
            return true;
        }

        $haystack = mb_strtolower($searchText.' '.$video['title'].' '.$video['channel'].' '.$video['watch_url']);

        foreach ($creator->media_blacklist_terms ?? [] as $term) {
            $term = mb_strtolower(trim((string) $term));
            if ($term !== '' && str_contains($haystack, $term)) {
                return true;
            }
        }

        return false;
    }

    public function minimumAmount(Creator $creator, string $category): int
    {
        $mediaMinimum = $category === 'music'
            ? (int) ($creator->music_min_amount ?? 2000)
            : (int) ($creator->video_min_amount ?? 2000);
        $minimumSeconds = max(10, (int) ($creator->media_min_seconds ?? 10));
        $rateAmount = max(1, (int) ($creator->media_rate_amount ?? 1000));
        $rateSeconds = max(1, (int) ($creator->media_rate_seconds ?? 5));
        $minimumForDuration = intdiv(($minimumSeconds * $rateAmount) + $rateSeconds - 1, $rateSeconds);

        return max(
            (int) $creator->min_amount,
            $mediaMinimum,
            (int) config('donation.min_amount_global', 1000),
            $minimumForDuration,
        );
    }

    public function calculate(Creator $creator, string $category, int $amount): int
    {
        $minimumAmount = $this->minimumAmount($creator, $category);
        if ($amount < $minimumAmount) {
            throw new InvalidArgumentException(
                'Minimal donasi untuk media ini adalah Rp'.number_format($minimumAmount, 0, ',', '.').'.',
            );
        }

        $rateAmount = max(1, (int) ($creator->media_rate_amount ?? 1000));
        $rateSeconds = max(1, (int) ($creator->media_rate_seconds ?? 5));
        $minimumSeconds = max(10, (int) ($creator->media_min_seconds ?? 10));
        $maximumSeconds = max($minimumSeconds, min(180, (int) ($creator->media_max_seconds ?? 180)));
        $seconds = intdiv($amount * $rateSeconds, $rateAmount);

        if ($seconds < $minimumSeconds) {
            throw new InvalidArgumentException('Nominal donasi belum memenuhi durasi minimum media.');
        }

        return min($seconds, $maximumSeconds);
    }
}
