<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class GenericLinkProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'other';
    }

    public function category(): string
    {
        return 'link';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return true;
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $label = match (true) {
            $this->matchesDomain($host, ['kick.com']) => 'Kick',
            $this->matchesDomain($host, ['bilibili.com', 'bilibili.tv', 'b23.tv']) => 'Bilibili',
            $this->matchesDomain($host, ['rumble.com']) => 'Rumble',
            $this->matchesDomain($host, ['threads.net', 'threads.com']) => 'Threads',
            default => 'Video Eksternal',
        };

        return $this->result($url, $label, null, $startSeconds, 'auto', 'link');
    }
}
