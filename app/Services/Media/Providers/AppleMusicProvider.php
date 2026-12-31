<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class AppleMusicProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'apple_music';
    }

    public function category(): string
    {
        return 'music';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['music.apple.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if (str_starts_with(strtolower($url), 'https://') && preg_match('#^/[a-z]{2}/(album|song|playlist)/#i', $path) === 1) {
            $embed = 'https://embed.music.apple.com'.$path;
            if (isset($query['i']) && ctype_digit($query['i'])) {
                $embed .= '?i='.$query['i'];
            }
        }

        return $this->result($url, 'Apple Music', $embed, $startSeconds, '16/5', 'music');
    }
}
