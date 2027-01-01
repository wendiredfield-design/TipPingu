<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeSearchService
{
    private const MIN_SONG_DURATION_SECONDS = 60;

    private const MAX_SONG_DURATION_SECONDS = 600;

    /** @var list<string> */
    private const OFFICIAL_MUSIC_TOPICS = [
        'music',
        'pop_music',
        'rock_music',
        'hip_hop_music',
        'electronic_music',
        'rhythm_and_blues',
        'jazz',
        'classical_music',
        'country_music',
        'music_of_asia',
        'music_of_latin_america',
        'soul_music',
        'reggae',
        'independent_music',
        'christian_music',
        'heavy_metal',
        'singing',
        'song',
    ];

    /** @var list<string> */
    private const NON_MUSIC_BLACKLIST = [
        'reaction',
        'podcast',
        'tutorial',
        'gameplay',
        'stream',
        'clip',
        'shorts',
        'meme',
        'prank',
        'vlog',
        'unboxing',
        'review',
        'interview',
        'trailer',
        'pidato',
        'berita',
        'news',
        'kampanye',
        'debat',
        'oc',
        'animation',
        'sprunki',
    ];

    public function isConfigured(): bool
    {
        $key = config('services.youtube.api_key');

        return is_string($key) && trim($key) !== '';
    }

    /**
     * Search YouTube music videos using YouTube Data API v3 with strict validation.
     *
     * @return array{configured: bool, items: array<int, array{video_id: string, title: string, channel: string, thumbnail: ?string, duration_seconds: int, duration_label: string, url: string, embed_url: string}>, message: ?string}
     */
    public function search(string $rawQuery, int $limit = 6): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $rawQuery) ?? '');
        if (mb_strlen($query) < 2) {
            return [
                'configured' => $this->isConfigured(),
                'items' => [],
                'message' => 'Masukkan minimal 2 karakter judul lagu atau penyanyi.',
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
        $fetchLimit = min(25, max($safeLimit * 2, 10));
        $cacheKey = 'youtube:search:v2:'.hash('sha256', mb_strtolower($query).'|'.$safeLimit);

        try {
            $items = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($query, $safeLimit, $fetchLimit): array {
                $response = Http::baseUrl('https://www.googleapis.com')
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->get('/youtube/v3/search', [
                        'part' => 'snippet',
                        'type' => 'video',
                        'topicId' => '/m/04rlf',
                        'videoCategoryId' => '10',
                        'videoEmbeddable' => 'true',
                        'safeSearch' => 'moderate',
                        'maxResults' => $fetchLimit,
                        'q' => $query,
                        'key' => (string) config('services.youtube.api_key'),
                    ]);

                if (! $response->successful()) {
                    Log::warning('youtube.search_failed', ['status' => $response->status()]);

                    return [];
                }

                $rawItems = $response->json('items');
                if (! is_array($rawItems) || $rawItems === []) {
                    return [];
                }

                $candidateIds = [];
                foreach ($rawItems as $item) {
                    $videoId = is_string($item['id']['videoId'] ?? null) ? $item['id']['videoId'] : '';
                    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1 && ! in_array($videoId, $candidateIds, true)) {
                        $candidateIds[] = $videoId;
                    }
                }

                if ($candidateIds === []) {
                    return [];
                }

                // Always validate candidates via videos endpoint (snippet, contentDetails, topicDetails)
                $details = Http::baseUrl('https://www.googleapis.com')
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->get('/youtube/v3/videos', [
                        'part' => 'snippet,contentDetails,topicDetails',
                        'id' => implode(',', $candidateIds),
                        'key' => (string) config('services.youtube.api_key'),
                    ]);

                if (! $details->successful()) {
                    Log::warning('youtube.videos_validation_failed', ['status' => $details->status()]);

                    return [];
                }

                $videoItems = $details->json('items');
                if (! is_array($videoItems) || $videoItems === []) {
                    return [];
                }

                $results = [];
                foreach ($videoItems as $vItem) {
                    if (! is_array($vItem)) {
                        continue;
                    }
                    $videoId = is_string($vItem['id'] ?? null) ? $vItem['id'] : '';
                    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1) {
                        continue;
                    }

                    if (! $this->passesStrictMusicValidation($vItem)) {
                        continue;
                    }

                    $durationSeconds = $this->parseIsoDuration((string) ($vItem['contentDetails']['duration'] ?? ''));
                    if (
                        $durationSeconds === null
                        || $durationSeconds < self::MIN_SONG_DURATION_SECONDS
                        || $durationSeconds > self::MAX_SONG_DURATION_SECONDS
                    ) {
                        continue;
                    }

                    $snippet = is_array($vItem['snippet'] ?? null) ? $vItem['snippet'] : [];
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
                        'duration_seconds' => $durationSeconds,
                        'duration_label' => $this->formatDuration($durationSeconds),
                        'url' => "https://www.youtube.com/watch?v={$videoId}",
                        'embed_url' => "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0",
                    ];

                    if (count($results) >= $safeLimit) {
                        break;
                    }
                }

                return $results;
            });

            return [
                'configured' => true,
                'items' => $items,
                'message' => $items === [] ? 'Lagu musik resmi (durasi 1–10 menit) tidak ditemukan. Coba kata kunci lain.' : null,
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

    /**
     * Validate that a YouTube video ID strictly qualifies as music.
     */
    public function isMusicVideo(string $urlOrVideoId): bool
    {
        $videoId = $this->extractVideoId($urlOrVideoId);
        if ($videoId === null) {
            return false;
        }

        if (! $this->isConfigured()) {
            return true;
        }

        $cacheKey = 'youtube:music_check:v2:'.$videoId;

        return (bool) Cache::remember($cacheKey, now()->addHours(6), function () use ($videoId): bool {
            try {
                $response = Http::baseUrl('https://www.googleapis.com')
                    ->acceptJson()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->get('/youtube/v3/videos', [
                        'part' => 'snippet,contentDetails,topicDetails',
                        'id' => $videoId,
                        'key' => (string) config('services.youtube.api_key'),
                    ]);

                if (! $response->successful()) {
                    return false;
                }

                $item = $response->json('items.0');
                if (! is_array($item)) {
                    return false;
                }

                return $this->passesStrictMusicValidation($item);
            } catch (\Throwable) {
                return false;
            }
        });
    }

    /**
     * Require at least one strong official music signal and block non-music keywords.
     *
     * @param  array<string, mixed>  $item
     */
    private function passesStrictMusicValidation(array $item): bool
    {
        $snippet = is_array($item['snippet'] ?? null) ? $item['snippet'] : [];
        $title = (string) ($snippet['title'] ?? '');
        $channel = (string) ($snippet['channelTitle'] ?? '');
        $combined = mb_strtolower($title.' '.$channel);

        $containsBlacklisted = false;
        foreach (self::NON_MUSIC_BLACKLIST as $word) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/iu', $combined) === 1) {
                $containsBlacklisted = true;
                break;
            }
        }

        // Rule 1: Official YouTube music topic URL in topicDetails.topicCategories
        $topics = is_array($item['topicDetails']['topicCategories'] ?? null)
            ? $item['topicDetails']['topicCategories']
            : [];
        foreach ($topics as $topic) {
            if (! is_string($topic)) {
                continue;
            }
            $slug = strtolower((string) basename((string) parse_url($topic, PHP_URL_PATH)));
            if (in_array($slug, self::OFFICIAL_MUSIC_TOPICS, true)) {
                return ! $containsBlacklisted;
            }
        }

        // Rule 2: Channel ends with " - Topic" (case-insensitive) or contains "VEVO"
        $channelTrimmed = trim($channel);
        if (
            preg_match('/\s-\s*Topic$/i', $channelTrimmed) === 1
            || stripos($channelTrimmed, 'VEVO') !== false
        ) {
            return ! $containsBlacklisted;
        }

        // Do NOT allow videos solely based on snippet.categoryId === '10'.
        return false;
    }

    private function parseIsoDuration(string $iso): ?int
    {
        if (preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso, $dm) !== 1) {
            return null;
        }

        $secs = ((int) ($dm[1] ?? 0) * 3600) + ((int) ($dm[2] ?? 0) * 60) + (int) ($dm[3] ?? 0);

        return $secs > 0 ? $secs : null;
    }

    private function formatDuration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h > 0
            ? sprintf('%d:%02d:%02d', $h, $m, $s)
            : sprintf('%d:%02d', $m, $s);
    }

    private function extractVideoId(string $input): ?string
    {
        $trimmed = trim($input);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $trimmed) === 1) {
            return $trimmed;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        parse_str((string) ($parts['query'] ?? ''), $query);

        if ($host === 'youtu.be' && preg_match('#^/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
            return $m[1];
        }
        if (isset($query['v']) && is_string($query['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $query['v']) === 1) {
            return $query['v'];
        }
        if (preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:$|/)#', $path, $m) === 1) {
            return $m[1];
        }

        return null;
    }
}
