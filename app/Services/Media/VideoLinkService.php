<?php

declare(strict_types=1);

namespace App\Services\Media;

use InvalidArgumentException;

class VideoLinkService
{
    /**
     * Parse and sanitize a user-provided video URL.
     * Only http:// and https:// schemes are permitted. No arbitrary iframes are allowed.
     *
     * @return array{url: string, provider: string, embed_url: ?string, label: string}
     */
    public function parse(string $rawUrl): array
    {
        $url = trim($rawUrl);
        if ($url === '' || strlen($url) > 500) {
            throw new InvalidArgumentException('Link video tidak valid atau terlalu panjang (maksimal 500 karakter).');
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Format link video tidak valid. Pastikan diawali https:// atau http://');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Link video tidak dapat diproses.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Hanya link video dengan protokol http:// atau https:// yang diizinkan.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $this->isDisallowedHost($host)) {
            throw new InvalidArgumentException('Domain link video tidak diizinkan.');
        }

        $path = (string) ($parts['path'] ?? '');
        $query = [];
        if (isset($parts['query'])) {
            parse_str((string) $parts['query'], $query);
        }

        // YouTube (youtube.com, youtu.be, m.youtube.com, music.youtube.com)
        if ($this->matchesDomain($host, ['youtube.com', 'youtu.be'])) {
            $videoId = $this->extractYouTubeId($host, $path, $query);
            if ($videoId !== null) {
                return [
                    'url' => $url,
                    'provider' => 'youtube',
                    'embed_url' => "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0",
                    'label' => 'YouTube',
                ];
            }

            return [
                'url' => $url,
                'provider' => 'youtube',
                'embed_url' => null,
                'label' => 'YouTube',
            ];
        }

        // Vimeo
        if ($this->matchesDomain($host, ['vimeo.com', 'player.vimeo.com'])) {
            if (preg_match('#/(?:video/)?(\d{5,12})(?:$|/|\?)#', $path, $m) === 1) {
                return [
                    'url' => $url,
                    'provider' => 'vimeo',
                    'embed_url' => "https://player.vimeo.com/video/{$m[1]}",
                    'label' => 'Vimeo',
                ];
            }

            return [
                'url' => $url,
                'provider' => 'vimeo',
                'embed_url' => null,
                'label' => 'Vimeo',
            ];
        }

        // TikTok
        if ($this->matchesDomain($host, ['tiktok.com', 'vt.tiktok.com', 'vm.tiktok.com'])) {
            return [
                'url' => $url,
                'provider' => 'tiktok',
                'embed_url' => null,
                'label' => 'TikTok',
            ];
        }

        // Twitch
        if ($this->matchesDomain($host, ['twitch.tv', 'clips.twitch.tv'])) {
            return [
                'url' => $url,
                'provider' => 'twitch',
                'embed_url' => null,
                'label' => 'Twitch',
            ];
        }

        // Instagram / Facebook / Dailymotion / Streamable / Generic safe link
        $label = match (true) {
            $this->matchesDomain($host, ['instagram.com']) => 'Instagram',
            $this->matchesDomain($host, ['facebook.com', 'fb.watch']) => 'Facebook',
            $this->matchesDomain($host, ['dailymotion.com', 'dai.ly']) => 'Dailymotion',
            $this->matchesDomain($host, ['streamable.com']) => 'Streamable',
            $this->matchesDomain($host, ['x.com', 'twitter.com']) => 'X / Twitter',
            default => 'Video Eksternal',
        };

        return [
            'url' => $url,
            'provider' => 'other',
            'embed_url' => null,
            'label' => $label,
        ];
    }

    private function extractYouTubeId(string $host, string $path, array $query): ?string
    {
        if ($this->matchesDomain($host, ['youtu.be'])) {
            if (preg_match('#^/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
                return $m[1];
            }
        }

        if (isset($query['v']) && is_string($query['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $query['v']) === 1) {
            return $query['v'];
        }

        if (preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $domains
     */
    private function matchesDomain(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function isDisallowedHost(string $host): bool
    {
        $blocked = ['localhost', '127.0.0.1', '0.0.0.0', '::1', '[::1]'];
        if (in_array($host, $blocked, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return false;
    }
}
