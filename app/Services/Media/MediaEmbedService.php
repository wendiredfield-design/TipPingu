<?php

declare(strict_types=1);

namespace App\Services\Media;

class MediaEmbedService
{
    public function __construct(
        private ?MediaDetectionService $detector = null,
    ) {
        $this->detector ??= new MediaDetectionService;
    }

    /**
     * Detect platform and build safe official embed payload.
     *
     * @return array{url: string, provider: string, category: string, embed_url: ?string, label: string, start_seconds: int, aspect: string, playable: bool}
     */
    public function resolve(string $rawUrl, int $startSeconds = 0): array
    {
        $detected = $this->detector->detect($rawUrl, $startSeconds);

        return $detected['provider']->build(
            $detected['url'],
            $detected['host'],
            $detected['path'],
            $detected['query'],
            $detected['start_seconds'],
        );
    }

    public function resolveTikTokEmbedFromUrl(string $rawUrl): ?string
    {
        return $this->detector->tikTokProvider()->resolveEmbedFromUrl($rawUrl);
    }
}
