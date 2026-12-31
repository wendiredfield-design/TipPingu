<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Services\Media\Contracts\MediaProviderInterface;
use App\Services\Media\Providers\AppleMusicProvider;
use App\Services\Media\Providers\DailymotionProvider;
use App\Services\Media\Providers\DirectMediaProvider;
use App\Services\Media\Providers\FacebookProvider;
use App\Services\Media\Providers\GenericLinkProvider;
use App\Services\Media\Providers\InstagramProvider;
use App\Services\Media\Providers\SoundCloudProvider;
use App\Services\Media\Providers\SpotifyProvider;
use App\Services\Media\Providers\StreamableProvider;
use App\Services\Media\Providers\TikTokProvider;
use App\Services\Media\Providers\TwitchProvider;
use App\Services\Media\Providers\TwitterProvider;
use App\Services\Media\Providers\VimeoProvider;
use App\Services\Media\Providers\YouTubeProvider;
use InvalidArgumentException;

class MediaDetectionService
{
    /** @var array<int, MediaProviderInterface> */
    private array $providers;

    public function __construct(
        private ?TikTokProvider $tikTok = null,
    ) {
        $this->tikTok ??= new TikTokProvider;
        $this->providers = [
            new YouTubeProvider,
            $this->tikTok,
            new InstagramProvider,
            new FacebookProvider,
            new TwitterProvider,
            new TwitchProvider,
            new VimeoProvider,
            new DailymotionProvider,
            new StreamableProvider,
            new SpotifyProvider,
            new SoundCloudProvider,
            new AppleMusicProvider,
            new DirectMediaProvider,
            new GenericLinkProvider,
        ];
    }

    /**
     * @return array{url: string, host: string, path: string, query: array<string, string>, start_seconds: int, provider: MediaProviderInterface}
     */
    public function detect(string $rawUrl, int $startSeconds = 0): array
    {
        $url = trim($rawUrl);
        if ($url === '' || strlen($url) > 500) {
            throw new InvalidArgumentException('Link media tidak valid atau terlalu panjang (maksimal 500 karakter).');
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Format link media tidak valid. Pastikan diawali https:// atau http://');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Link media tidak dapat diproses.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Hanya link media dengan protokol http:// atau https:// yang diizinkan.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || $this->isDisallowedHost($host)) {
            throw new InvalidArgumentException('Domain link media tidak diizinkan.');
        }

        $path = (string) ($parts['path'] ?? '');
        $query = [];
        if (isset($parts['query'])) {
            parse_str((string) $parts['query'], $rawQuery);
            foreach ($rawQuery as $k => $v) {
                if (is_string($k) && is_string($v)) {
                    $query[$k] = $v;
                }
            }
        }
        $fragment = (string) ($parts['fragment'] ?? '');

        $effectiveStart = max(0, min(86400, $startSeconds));
        if ($effectiveStart === 0) {
            $effectiveStart = $this->extractStartSeconds($query, $fragment);
        }

        foreach ($this->providers as $provider) {
            if ($provider->matches($host, $path, $query)) {
                return [
                    'url' => $url,
                    'host' => $host,
                    'path' => $path,
                    'query' => $query,
                    'start_seconds' => $effectiveStart,
                    'provider' => $provider,
                ];
            }
        }

        return [
            'url' => $url,
            'host' => $host,
            'path' => $path,
            'query' => $query,
            'start_seconds' => $effectiveStart,
            'provider' => new GenericLinkProvider,
        ];
    }

    public function tikTokProvider(): TikTokProvider
    {
        return $this->tikTok;
    }

    /**
     * @param  array<string, string>  $query
     */
    private function extractStartSeconds(array $query, string $fragment): int
    {
        foreach (['start', 't'] as $key) {
            if (isset($query[$key])) {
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
            $total += ((int) ($m[3] ?? 0));
        }

        return $total;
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
