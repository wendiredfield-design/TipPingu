<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeSearchService
{
    public function isConfigured(): bool
    {
        $key = config('services.youtube.api_key');

        return is_string($key) && trim($key) !== '';
    }

    /**
     * Search YouTube videos by title using the official YouTube Data API v3.
     *
     * @return array{configured: bool, items: array<int, array{video_id: string, title: string, channel: string, thumbnail: ?string, url: string, embed_url: string}>, message: ?string}
     */
    public function search(string $rawQuery, int $limit = 6): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $rawQuery) ?? '');
        if (mb_strlen($query) < 2) {
            return [
                'configured' => $this->isConfigured(),
                'items' => [],
                'message' => 'Masukkan minimal 2 karakter judul lagu atau video.',
            ];
        }

        if (mb_strlen($query) > 100) {
            $query = mb_substr($query, 0, 100);
        }

        if (! $this->isConfigured()) {
            return [
                'configured' => false,
                'items' => [],
                'message' => 'Pencarian judul YouTube belum aktif (YOUTUBE_API_KEY belum diatur). Kamu tetap bisa menempel link YouTube langsung.',
            ];
        }

        $safeLimit = max(1, min(10, $limit));
        $cacheKey = 'youtube:search:'.hash('sha256', mb_strtolower($query).'|'.$safeLimit);

        try {
            $items = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($query, $safeLimit): array {
                $response = Http::baseUrl('https://www.googleapis.com')
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->get('/youtube/v3/search', [
                        'part' => 'snippet',
                        'type' => 'video',
                        'videoEmbeddable' => 'true',
                        'safeSearch' => 'moderate',
                        'maxResults' => $safeLimit,
                        'q' => $query,
                        'key' => (string) config('services.youtube.api_key'),
                    ]);

                if (! $response->successful()) {
                    Log::warning('youtube.search_failed', ['status' => $response->status()]);

                    return [];
                }

                $rawItems = $response->json('items');
                if (! is_array($rawItems)) {
                    return [];
                }

                $results = [];
                foreach ($rawItems as $item) {
                    $videoId = is_string($item['id']['videoId'] ?? null) ? $item['id']['videoId'] : '';
                    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1) {
                        continue;
                    }
                    $snippet = is_array($item['snippet'] ?? null) ? $item['snippet'] : [];
                    $title = html_entity_decode((string) ($snippet['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $channel = html_entity_decode((string) ($snippet['channelTitle'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $thumb = $snippet['thumbnails']['medium']['url']
                        ?? $snippet['thumbnails']['default']['url']
                        ?? null;
                    if (! is_string($thumb) || ! str_starts_with($thumb, 'https://')) {
                        $thumb = null;
                    }

                    $results[] = [
                        'video_id' => $videoId,
                        'title' => trim($title),
                        'channel' => trim($channel),
                        'thumbnail' => $thumb,
                        'url' => "https://www.youtube.com/watch?v={$videoId}",
                        'embed_url' => "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0",
                    ];
                }

                return $results;
            });

            return [
                'configured' => true,
                'items' => $items,
                'message' => $items === [] ? 'Lagu atau video tidak ditemukan. Coba kata kunci lain.' : null,
            ];
        } catch (\Throwable) {
            Log::warning('youtube.search_exception');

            return [
                'configured' => true,
                'items' => [],
                'message' => 'Pencarian YouTube sedang tidak tersedia. Kamu tetap bisa menempel link YouTube langsung.',
            ];
        }
    }
}
