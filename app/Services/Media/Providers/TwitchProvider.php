<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class TwitchProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'twitch';
    }

    public function category(): string
    {
        return 'video';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['twitch.tv', 'clips.twitch.tv']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $parentHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $embed = null;

        if (preg_match('#^/videos/(\d{6,15})(?:$|/)#', $path, $m) === 1) {
            $embed = 'https://player.twitch.tv/?video='.$m[1].'&parent='.rawurlencode((string) $parentHost);
            if ($startSeconds > 0) {
                $h = intdiv($startSeconds, 3600);
                $min = intdiv($startSeconds % 3600, 60);
                $s = $startSeconds % 60;
                $embed .= "&time={$h}h{$min}m{$s}s";
            }
        } elseif ($this->matchesDomain($host, ['clips.twitch.tv']) && preg_match('#^/([A-Za-z0-9_-]{4,100})(?:$|/)#', $path, $m) === 1) {
            $embed = 'https://clips.twitch.tv/embed?clip='.rawurlencode($m[1]).'&parent='.rawurlencode((string) $parentHost);
        } elseif (preg_match('#^/[^/]+/clip/([A-Za-z0-9_-]{4,100})(?:$|/)#', $path, $m) === 1) {
            $embed = 'https://clips.twitch.tv/embed?clip='.rawurlencode($m[1]).'&parent='.rawurlencode((string) $parentHost);
        }

        return $this->result($url, 'Twitch', $embed, $startSeconds, '16/9', 'video');
    }
}
