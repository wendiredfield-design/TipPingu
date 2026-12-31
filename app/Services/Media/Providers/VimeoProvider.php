<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class VimeoProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'vimeo';
    }

    public function category(): string
    {
        return 'video';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['vimeo.com', 'player.vimeo.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if (preg_match('#/(?:video/)?(\d{5,12})(?:$|/|\?)#', $path, $m) === 1) {
            $embed = "https://player.vimeo.com/video/{$m[1]}";
            if ($startSeconds > 0) {
                $embed .= "#t={$startSeconds}s";
            }
        }

        return $this->result($url, 'Vimeo', $embed, $startSeconds, '16/9', 'video');
    }
}
