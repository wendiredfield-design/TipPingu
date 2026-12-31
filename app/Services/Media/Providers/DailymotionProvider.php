<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class DailymotionProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'dailymotion';
    }

    public function category(): string
    {
        return 'video';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['dailymotion.com', 'dai.ly']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if ($this->matchesDomain($host, ['dai.ly']) && preg_match('#^/([A-Za-z0-9]{5,12})(?:$|/)#', $path, $m) === 1) {
            $embed = "https://www.dailymotion.com/embed/video/{$m[1]}";
        } elseif (preg_match('#^/(?:video|embed/video)/([A-Za-z0-9]{5,12})(?:$|/)#', $path, $m) === 1) {
            $embed = "https://www.dailymotion.com/embed/video/{$m[1]}";
        }
        if ($embed !== null && $startSeconds > 0) {
            $embed .= "?start={$startSeconds}";
        }

        return $this->result($url, 'Dailymotion', $embed, $startSeconds, '16/9', 'video');
    }
}
