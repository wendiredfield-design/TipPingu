<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class TwitterProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'twitter';
    }

    public function category(): string
    {
        return 'social';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return $this->matchesDomain($host, ['x.com', 'twitter.com']);
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $embed = null;
        if (preg_match('#/status/(\d{10,25})(?:$|/|\?)#', $path, $m) === 1) {
            $embed = "https://platform.twitter.com/embed/Tweet.html?id={$m[1]}&theme=dark";
        }

        return $this->result($url, 'X / Twitter', $embed, $startSeconds, '16/9', 'social');
    }
}
