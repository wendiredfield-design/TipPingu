<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

class DirectMediaProvider extends AbstractMediaProvider
{
    public function name(): string
    {
        return 'direct_media';
    }

    public function category(): string
    {
        return 'link';
    }

    public function matches(string $host, string $path, array $query): bool
    {
        return preg_match('/\.(?:mp4|webm|ogg|ogv|mov|m4v|mp3|wav|m4a|aac|flac|jpg|jpeg|png|webp|gif)$/i', $path) === 1;
    }

    public function build(string $url, string $host, string $path, array $query, int $startSeconds): array
    {
        $isHttps = str_starts_with(strtolower($url), 'https://');

        if (preg_match('/\.(?:mp4|webm|ogg|ogv|mov|m4v)$/i', $path) === 1) {
            return [
                'url' => $url,
                'provider' => 'direct_video',
                'category' => 'video',
                'embed_url' => $isHttps ? $url : null,
                'label' => 'Video Langsung',
                'start_seconds' => max(0, min(86400, $startSeconds)),
                'aspect' => '16/9',
                'playable' => $isHttps,
            ];
        }

        if (preg_match('/\.(?:mp3|wav|m4a|aac|flac)$/i', $path) === 1) {
            return [
                'url' => $url,
                'provider' => 'direct_audio',
                'category' => 'audio',
                'embed_url' => $isHttps ? $url : null,
                'label' => 'Audio Langsung',
                'start_seconds' => max(0, min(86400, $startSeconds)),
                'aspect' => '16/5',
                'playable' => $isHttps,
            ];
        }

        return [
            'url' => $url,
            'provider' => 'direct_image',
            'category' => 'image',
            'embed_url' => $isHttps ? $url : null,
            'label' => 'Gambar / GIF',
            'start_seconds' => 0,
            'aspect' => 'auto',
            'playable' => $isHttps,
        ];
    }
}
