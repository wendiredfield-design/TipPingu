<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

use App\Services\Media\Contracts\MediaProviderInterface;

abstract class AbstractMediaProvider implements MediaProviderInterface
{
    /**
     * @param  array<int, string>  $domains
     */
    protected function matchesDomain(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    protected function isDisallowedHost(string $host): bool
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

    /**
     * @return array{url: string, provider: string, category: string, embed_url: ?string, label: string, start_seconds: int, aspect: string, playable: bool}
     */
    protected function result(
        string $url,
        string $label,
        ?string $embedUrl,
        int $startSeconds = 0,
        string $aspect = '16/9',
        ?string $categoryOverride = null,
    ): array {
        return [
            'url' => $url,
            'provider' => $this->name(),
            'category' => $categoryOverride ?? $this->category(),
            'embed_url' => $embedUrl,
            'label' => $label,
            'start_seconds' => max(0, min(86400, $startSeconds)),
            'aspect' => $aspect,
            'playable' => $embedUrl !== null,
        ];
    }
}
