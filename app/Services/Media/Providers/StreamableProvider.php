<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class StreamableProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'streamable';
    }

    public function category(): string
    {
        return 'video';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['streamable.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if (preg_match('#^/(?:e/)?([A-Za-z0-9]{4,16})(?:$|/)#', $path, $m) === 1) {
            $embed = "https://streamable.com/e/{$m[1]}";
        }

        return $this->result($url, 'Streamable', $embed, $startSeconds, '16/9', 'video');
    }
}
