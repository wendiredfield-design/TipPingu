<?php

declare(strict_types=1);

namespace App\Services\Media\Contracts;

interface MediaProviderInterface
{
    public function name(): string;

    /**
     * Category: video | social | music | audio | image | link
     */
    public function category(): string;

    /**
     * @param  array<string, string>  $query
     */
    public function matches(string $host, string $path, array $query): bool;

    /**
     * @param  array<string, string>  $query
     * @return array{url: string, provider: string, category: string, embed_url: ?string, label: string, start_seconds: int, aspect: string, playable: bool}
     */
    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array;
}
