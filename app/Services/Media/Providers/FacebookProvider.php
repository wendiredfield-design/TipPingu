<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class FacebookProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'facebook';
    }

    public function category(): string
    {
        return 'social';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['facebook.com', 'fb.watch']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        $isReel = preg_match('#/reel/#i', $path) === 1;
        if (
            str_starts_with(strtolower($url), 'https://')
            && (
                $this->matchesDomain($host, ['fb.watch'])
                || preg_match('#/(?:videos|reel|watch|share/v|share/r)#i', $path) === 1
                || isset($query['v'])
            )
        ) {
            $embed = 'https://www.facebook.com/plugins/video.php?href='.rawurlencode($url).'&show_text=false';
        }

        return $this->result($url, $isReel ? 'Facebook Reels' : 'Facebook Video', $embed, $startSeconds, $isReel ? '9/16' : '16/9', 'social');
    }
}
