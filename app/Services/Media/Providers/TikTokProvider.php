<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TikTokProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'tiktok';
    }

    public function category(): string
    {
        return 'social';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['tiktok.com', 'vt.tiktok.com', 'vm.tiktok.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = $this->extractEmbedFromPath($path);
        $resolvedUrl = $url;

        if ($embed === null && $this->isShortUrl($host, $path)) {
            $target = $this->resolveShortLink($url);
            if ($target !== null) {
                $resolvedUrl = $target;
                $targetPath = (string) (parse_url($target, PHP_URL_PATH) ?? '');
                $embed = $this->extractEmbedFromPath($targetPath);
            }
        }

        return $this->result($resolvedUrl, 'TikTok', $embed, $startSeconds, '16/9', 'social');
    }

    public function extractEmbedFromPath(string $path): ?string
    {
        if (preg_match('#/(?:video|v)/(\d{10,25})(?:$|/|\?)#', $path, $m) === 1) {
            return "https://www.tiktok.com/player/v1/{$m[1]}?music_info=0&description=0&controls=1&autoplay=1&rel=0&loop=0&native_context_menu=0";
        }

        return null;
    }

    public function resolveEmbedFromUrl(string $rawUrl): ?string
    {
        $parts = parse_url($rawUrl);
        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $direct = $this->extractEmbedFromPath($path);
        if ($direct !== null) {
            return $direct;
        }

        if (! $this->isShortUrl($host, $path)) {
            return null;
        }

        $target = $this->resolveShortLink($rawUrl);
        if ($target === null) {
            return null;
        }

        return $this->extractEmbedFromPath((string) (parse_url($target, PHP_URL_PATH) ?? ''));
    }

    private function isShortUrl(string $host, string $path): bool
    {
        return $this->matchesDomain($host, ['vt.tiktok.com', 'vm.tiktok.com'])
            || ($this->matchesDomain($host, ['tiktok.com']) && str_starts_with($path, '/t/'));
    }

    private function resolveShortLink(string $url): ?string
    {
        $cacheKey = 'tiktok:resolve:'.hash('sha256', $url);
        try {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }

            $current = $url;
            for ($hop = 0; $hop < 3; $hop++) {
                $parts = parse_url($current);
                $host = strtolower((string) ($parts['host'] ?? ''));
                $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                if (
                    ! in_array($scheme, ['http', 'https'], true)
                    || ! $this->matchesDomain($host, ['tiktok.com', 'vt.tiktok.com', 'vm.tiktok.com'])
                    || $this->isDisallowedHost($host)
                ) {
                    return null;
                }

                $response = Http::withOptions(['allow_redirects' => false])
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; TipPinguBot/1.0)'])
                    ->connectTimeout(2)
                    ->timeout(3)
                    ->get($current);

                $location = $response->header('Location');
                if (! is_string($location) || trim($location) === '') {
                    break;
                }
                $location = trim($location);
                if (str_starts_with($location, '/')) {
                    $location = "{$scheme}://{$host}{$location}";
                }
                $nextParts = parse_url($location);
                $nextHost = strtolower((string) ($nextParts['host'] ?? ''));
                if (! $this->matchesDomain($nextHost, ['tiktok.com', 'vt.tiktok.com', 'vm.tiktok.com'])) {
                    return null;
                }
                $current = $location;
                if ($this->extractEmbedFromPath((string) ($nextParts['path'] ?? '')) !== null) {
                    Cache::put($cacheKey, $current, now()->addHours(6));

                    return $current;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
