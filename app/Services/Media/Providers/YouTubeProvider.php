<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class YouTubeProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'youtube';
    }

    public function category(): string
    {
        return 'video';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['youtube.com', 'youtu.be']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $isMusic = $host === 'music.youtube.com';
        $isShort = str_starts_with($path, '/shorts/');
        $videoId = $this->extractVideoId($host, $path, $query);

        if ($videoId === null) {
            return $this->result($url, $isMusic ? 'YouTube Music' : 'YouTube', null, $startSeconds, '16/9', $isMusic ? 'music' : 'video');
        }

        $embed = "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0";
        if ($startSeconds > 0 && ! $isMusic) {
            $embed .= "&start={$startSeconds}";
        }

        return $this->result(
            url: $url,
            label: $isMusic ? 'YouTube Music' : ($isShort ? 'YouTube Shorts' : 'YouTube'),
            embedUrl: $embed,
            startSeconds: $startSeconds,
            aspect: $isShort ? '9/16' : '16/9',
            categoryOverride: $isMusic ? 'music' : 'video',
        );
    }

    /**
     * @param  array<string, string>  $query
     */
    private function extractVideoId(string $host, string $path, array $query): ?string
    {
        if ($this->matchesDomain($host, ['youtu.be']) && preg_match('#^/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
            return $m[1];
        }

        if (isset($query['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $query['v']) === 1) {
            return $query['v'];
        }

        if (preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
            return $m[1];
        }

        return null;
    }
}
