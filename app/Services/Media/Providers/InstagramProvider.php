<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class InstagramProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'instagram';
    }

    public function category(): string
    {
        return 'social';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['instagram.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        $label = 'Instagram';
        if (preg_match('#^/(reel|reels|p|tv)/([A-Za-z0-9_-]{5,30})(?:$|/|\?)#i', $path, $m) === 1) {
            $rawKind = strtolower($m[1]);
            $kind = $rawKind === 'reels' ? 'reel' : $rawKind;
            $embed = "https://www.instagram.com/{$kind}/{$m[2]}/embed/";
            $label = match ($kind) {
                'reel' => 'Instagram Reels',
                'p' => 'Instagram Post',
                'tv' => 'Instagram Video',
                default => 'Instagram',
            };
        }

        return $this->result($url, $label, $embed, $startSeconds, '9/16', 'social');
    }
}
