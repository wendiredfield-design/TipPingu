<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class SpotifyProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'spotify';
    }

    public function category(): string
    {
        return 'music';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['open.spotify.com', 'spotify.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        $label = 'Spotify';
        if (preg_match('#^/(?:intl-[a-z-]+/)?(track|album|playlist|episode|show)/([A-Za-z0-9]{15,30})(?:$|/|\?)#i', $path, $m) === 1) {
            $kind = strtolower($m[1]);
            $embed = "https://open.spotify.com/embed/{$kind}/{$m[2]}?utm_source=generator&theme=0";
            $label = 'Spotify '.ucfirst($kind);
        }

        return $this->result($url, $label, $embed, $startSeconds, '16/5', 'music');
    }
}
