<?php

declare(strict_types=1);

namespace App\Services\Media;

/**
 * Backward-compatible facade delegating to the modular MediaEmbedService.
 */
class VideoLinkService
{
    public function __construct(
        private ?MediaEmbedService $embed = null,
    ) {
        $this->embed ??= new MediaEmbedService;
    }

    /**
     * @return array{url: string, provider: string, category: string, embed_url: ?string, label: string, start_seconds: int, aspect: string, playable: bool}
     */
    public function parse(string $rawUrl, int $startSeconds = 0): array
    {
        return $this->embed->resolve($rawUrl, $startSeconds);
    }

    public function resolveTikTokEmbedFromUrl(string $rawUrl): ?string
    {
        return $this->embed->resolveTikTokEmbedFromUrl($rawUrl);
    }
}
