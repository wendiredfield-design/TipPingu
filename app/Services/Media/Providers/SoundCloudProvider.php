<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class SoundCloudProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'soundcloud';
    }

    public function category(): string
    {
        return 'music';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['soundcloud.com', 'on.soundcloud.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if (str_starts_with(strtolower($url), 'https://') && strlen($path) > 1 && $host !== 'on.soundcloud.com') {
            $embed = 'https://w.soundcloud.com/player/?url='.rawurlencode($url).'&color=%23E32636&auto_play=true&hide_related=true&show_comments=false&show_user=true&show_reposts=false&show_teaser=false&visual=true';
        }

        return $this->result($url, 'SoundCloud', $embed, $startSeconds, '16/9', 'music');
    }
}
