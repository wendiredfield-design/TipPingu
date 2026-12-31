<?php

declare(strict_types=1);

namespace App\Services\Media;

use InvalidArgumentException;

class VideoLinkService
{
    /**
     * Parse and sanitize a user-provided video URL from any supported or external platform.
     * Only http:// and https:// schemes are permitted. No arbitrary iframes are allowed.
     *
     * @return array{url: string, provider: string, embed_url: ?string, label: string, start_seconds: int}
     */
    public function parse(string $rawUrl, int $startSeconds = 0): array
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
        $fragment = (string) ($parts['fragment'] ?? '');

        $effectiveStart = max(0, min(86400, $startSeconds));
        if ($effectiveStart === 0) {
            $effectiveStart = $this->extractStartSeconds($query, $fragment);
        }

        // YouTube (youtube.com, youtu.be, m.youtube.com, music.youtube.com)
        if ($this->matchesDomain($host, ['youtube.com', 'youtu.be'])) {
            $videoId = $this->extractYouTubeId($host, $path, $query);
            if ($videoId !== null) {
                $embed = "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0";
                if ($effectiveStart > 0) {
                    $embed .= "&start={$effectiveStart}";
                }

                return [
                    'url' => $url,
                    'provider' => 'youtube',
                    'embed_url' => $embed,
                    'label' => 'YouTube',
                    'start_seconds' => $effectiveStart,
                ];
            }

            return [
                'url' => $url,
                'provider' => 'youtube',
                'embed_url' => null,
                'label' => 'YouTube',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Vimeo
        if ($this->matchesDomain($host, ['vimeo.com', 'player.vimeo.com'])) {
            if (preg_match('#/(?:video/)?(\d{5,12})(?:$|/|\?)#', $path, $m) === 1) {
                $embed = "https://player.vimeo.com/video/{$m[1]}";
                if ($effectiveStart > 0) {
                    $embed .= "#t={$effectiveStart}s";
                }

                return [
                    'url' => $url,
                    'provider' => 'vimeo',
                    'embed_url' => $embed,
                    'label' => 'Vimeo',
                    'start_seconds' => $effectiveStart,
                ];
            }

            return [
                'url' => $url,
                'provider' => 'vimeo',
                'embed_url' => null,
                'label' => 'Vimeo',
                'start_seconds' => $effectiveStart,
            ];
        }

        // TikTok (full video URL supports official TikTok player v1 embed)
        if ($this->matchesDomain($host, ['tiktok.com', 'vt.tiktok.com', 'vm.tiktok.com'])) {
            $embed = null;
            if (preg_match('#/(?:video|v)/(\d{10,25})(?:$|/|\?)#', $path, $m) === 1) {
                $embed = "https://www.tiktok.com/player/v1/{$m[1]}?music_info=1&description=1";
            }

            return [
                'url' => $url,
                'provider' => 'tiktok',
                'embed_url' => $embed,
                'label' => 'TikTok',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Instagram Reels / Posts / TV
        if ($this->matchesDomain($host, ['instagram.com'])) {
            $embed = null;
            if (preg_match('#^/(reel|reels|p|tv)/([A-Za-z0-9_-]{5,30})(?:$|/|\?)#i', $path, $m) === 1) {
                $kind = strtolower($m[1]) === 'reels' ? 'reel' : strtolower($m[1]);
                $embed = "https://www.instagram.com/{$kind}/{$m[2]}/embed/";
            }

            return [
                'url' => $url,
                'provider' => 'instagram',
                'embed_url' => $embed,
                'label' => 'Instagram',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Twitch VOD & Clips
        if ($this->matchesDomain($host, ['twitch.tv', 'clips.twitch.tv'])) {
            $parentHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $embed = null;
            if (preg_match('#^/videos/(\d{6,15})(?:$|/)#', $path, $m) === 1) {
                $embed = 'https://player.twitch.tv/?video='.$m[1].'&parent='.rawurlencode((string) $parentHost);
                if ($effectiveStart > 0) {
                    $embed .= '&time='.$this->formatTwitchTime($effectiveStart);
                }
            } elseif ($this->matchesDomain($host, ['clips.twitch.tv']) && preg_match('#^/([A-Za-z0-9_-]{4,100})(?:$|/)#', $path, $m) === 1) {
                $embed = 'https://clips.twitch.tv/embed?clip='.rawurlencode($m[1]).'&parent='.rawurlencode((string) $parentHost);
            } elseif (preg_match('#^/[^/]+/clip/([A-Za-z0-9_-]{4,100})(?:$|/)#', $path, $m) === 1) {
                $embed = 'https://clips.twitch.tv/embed?clip='.rawurlencode($m[1]).'&parent='.rawurlencode((string) $parentHost);
            }

            return [
                'url' => $url,
                'provider' => 'twitch',
                'embed_url' => $embed,
                'label' => 'Twitch',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Dailymotion
        if ($this->matchesDomain($host, ['dailymotion.com', 'dai.ly'])) {
            $embed = null;
            if ($this->matchesDomain($host, ['dai.ly']) && preg_match('#^/([A-Za-z0-9]{5,12})(?:$|/)#', $path, $m) === 1) {
                $embed = "https://www.dailymotion.com/embed/video/{$m[1]}";
            } elseif (preg_match('#^/(?:video|embed/video)/([A-Za-z0-9]{5,12})(?:$|/)#', $path, $m) === 1) {
                $embed = "https://www.dailymotion.com/embed/video/{$m[1]}";
            }
            if ($embed !== null && $effectiveStart > 0) {
                $embed .= "?start={$effectiveStart}";
            }

            return [
                'url' => $url,
                'provider' => 'dailymotion',
                'embed_url' => $embed,
                'label' => 'Dailymotion',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Streamable
        if ($this->matchesDomain($host, ['streamable.com'])) {
            $embed = null;
            if (preg_match('#^/(?:e/)?([A-Za-z0-9]{4,16})(?:$|/)#', $path, $m) === 1) {
                $embed = "https://streamable.com/e/{$m[1]}";
            }

            return [
                'url' => $url,
                'provider' => 'streamable',
                'embed_url' => $embed,
                'label' => 'Streamable',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Facebook Videos / Reels / fb.watch
        if ($this->matchesDomain($host, ['facebook.com', 'fb.watch'])) {
            $embed = null;
            if ($scheme === 'https' && (
                $this->matchesDomain($host, ['fb.watch'])
                || preg_match('#/(?:videos|reel|watch|share/v|share/r)#i', $path) === 1
                || isset($query['v'])
            )) {
                $embed = 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($url).'&show_text=false';
            }

            return [
                'url' => $url,
                'provider' => 'facebook',
                'embed_url' => $embed,
                'label' => 'Facebook',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Direct video file URL (HTTPS only)
        if ($scheme === 'https' && preg_match('/\.(?:mp4|webm|ogg|ogv|mov|m4v)$/i', $path) === 1) {
            return [
                'url' => $url,
                'provider' => 'direct_video',
                'embed_url' => $url,
                'label' => 'Video Langsung',
                'start_seconds' => $effectiveStart,
            ];
        }

        // Other external platforms (X/Twitter, Kick, Bilibili, Rumble, Threads, etc.)
        $label = match (true) {
            $this->matchesDomain($host, ['x.com', 'twitter.com']) => 'X / Twitter',
            $this->matchesDomain($host, ['kick.com']) => 'Kick',
            $this->matchesDomain($host, ['bilibili.com', 'bilibili.tv', 'b23.tv']) => 'Bilibili',
            $this->matchesDomain($host, ['rumble.com']) => 'Rumble',
            $this->matchesDomain($host, ['threads.net', 'threads.com']) => 'Threads',
            default => 'Video Eksternal',
        };

        return [
            'url' => $url,
            'provider' => 'other',
            'embed_url' => null,
            'label' => $label,
            'start_seconds' => $effectiveStart,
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

    private function extractStartSeconds(array $query, string $fragment): int
    {
        foreach (['start', 't'] as $key) {
            if (isset($query[$key]) && is_string($query[$key])) {
                $parsed = $this->parseTimeValue($query[$key]);
                if ($parsed > 0) {
                    return min(86400, $parsed);
                }
            }
        }

        if ($fragment !== '' && preg_match('/t=([0-9hms]+)/i', $fragment, $m) === 1) {
            return min(86400, $this->parseTimeValue($m[1]));
        }

        return 0;
    }

    private function parseTimeValue(string $raw): int
    {
        $val = trim($raw);
        if (ctype_digit($val)) {
            return (int) $val;
        }

        $total = 0;
        if (preg_match('/(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?/i', $val, $m) === 1 && $m[0] !== '') {
            $total += ((int) ($m[1] ?? 0)) * 3600;
            $total += ((int) ($m[2] ?? 0)) * 60;
            $total += (int) ($m[3] ?? 0);
        }

        return $total;
    }

    private function formatTwitchTime(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return sprintf('%dh%dm%ds', $h, $m, $s);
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
