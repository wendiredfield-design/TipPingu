<?php

declare(strict_types=1);

namespace App\Services\Media;

use DateInterval;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class YouTubeDataService
{
    private const API_BASE_URL = 'https://youtube.googleapis.com/youtube/v3';

    private const DAILY_SEARCH_LIMIT = 100;

    /**
     * @return list<array{
     *     video_id: string,
     *     title: string,
     *     channel: string,
     *     duration_seconds: int,
     *     thumbnail_url: string,
     *     embed_url: string,
     *     watch_url: string
     * }>
     */
    public function search(string $query): array
    {
        $query = trim($query);
        $cacheKey = 'youtube:search:'.hash('sha256', mb_strtolower($query));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $day = now('UTC')->toDateString();
        $quotaKey = "youtube:search:quota:{$day}";

        return Cache::lock("youtube:search:lock:{$day}", 10)->block(5, function () use ($query, $cacheKey, $quotaKey): array {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }

            $used = (int) Cache::get($quotaKey, 0);
            if ($used >= self::DAILY_SEARCH_LIMIT) {
                throw new YouTubeQuotaExceededException('Kuota pencarian YouTube hari ini habis. Silakan gunakan tab Tempel Link.');
            }

            Cache::put($quotaKey, $used + 1, now('UTC')->endOfDay());

            $response = $this->request('search', [
                'part' => 'snippet',
                'type' => 'video',
                'q' => $query,
                'maxResults' => 10,
                'safeSearch' => 'strict',
                'videoEmbeddable' => 'true',
            ]);

            $ids = collect($response['items'] ?? [])
                ->map(fn (array $item): mixed => $item['id']['videoId'] ?? null)
                ->filter(fn (mixed $id): bool => is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1)
                ->unique()
                ->values()
                ->all();

            $videos = $ids === [] ? [] : $this->getVideos($ids);
            $results = array_values(array_filter($videos, static fn (array $video): bool => $video['embeddable']));
            $results = array_map(static fn (array $video): array => [
                'video_id' => $video['video_id'],
                'title' => $video['title'],
                'channel' => $video['channel'],
                'duration_seconds' => $video['duration_seconds'],
                'thumbnail_url' => "https://i.ytimg.com/vi/{$video['video_id']}/hqdefault.jpg",
                'embed_url' => "https://www.youtube-nocookie.com/embed/{$video['video_id']}?rel=0",
                'watch_url' => "https://www.youtube.com/watch?v={$video['video_id']}",
            ], $results);

            Cache::put($cacheKey, $results, now()->addMinutes(10));

            return $results;
        });
    }

    /**
     * @return array{
     *     video_id: string,
     *     title: string,
     *     channel: string,
     *     duration_seconds: int,
     *     thumbnail_url: string,
     *     embed_url: string,
     *     watch_url: string
     * }
     */
    public function video(string $videoId): array
    {
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1) {
            throw new YouTubeApiException('invalid_video_id', 'ID video YouTube tidak valid.');
        }

        $cacheKey = "youtube:video:{$videoId}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        return Cache::remember($cacheKey, now()->addHours(6), function () use ($videoId): array {
            $videos = $this->getVideos([$videoId]);
            $video = $videos[0] ?? null;

            if ($video === null || ! $video['embeddable']) {
                throw new YouTubeApiException('video_unavailable', 'Video tidak tersedia untuk embed.');
            }

            return [
                'video_id' => $video['video_id'],
                'title' => $video['title'],
                'channel' => $video['channel'],
                'duration_seconds' => $video['duration_seconds'],
                'thumbnail_url' => "https://i.ytimg.com/vi/{$video['video_id']}/hqdefault.jpg",
                'embed_url' => "https://www.youtube-nocookie.com/embed/{$video['video_id']}?rel=0",
                'watch_url' => "https://www.youtube.com/watch?v={$video['video_id']}",
            ];
        });
    }

    /**
     * @param  list<string>  $ids
     * @return list<array{video_id: string, title: string, channel: string, duration_seconds: int, embeddable: bool}>
     */
    private function getVideos(array $ids): array
    {
        $response = $this->request('videos', [
            'part' => 'snippet,contentDetails,status',
            'id' => implode(',', $ids),
            'maxResults' => count($ids),
        ]);

        $videos = [];
        foreach ($response['items'] ?? [] as $item) {
            $id = $item['id'] ?? null;
            $duration = $this->durationSeconds($item['contentDetails']['duration'] ?? null);
            if (! is_string($id) || $duration === null || $duration <= 0) {
                continue;
            }

            $videos[] = [
                'video_id' => $id,
                'title' => trim(strip_tags((string) ($item['snippet']['title'] ?? ''))),
                'channel' => trim(strip_tags((string) ($item['snippet']['channelTitle'] ?? ''))),
                'duration_seconds' => $duration,
                'embeddable' => ($item['status']['privacyStatus'] ?? null) === 'public'
                    && ($item['status']['embeddable'] ?? false) === true,
            ];
        }

        return $videos;
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $resource, array $query): array
    {
        $key = config('services.youtube.key');
        if (! is_string($key) || trim($key) === '') {
            throw new YouTubeApiException('key_missing', 'Kunci YouTube Data API belum dikonfigurasi pada server.');
        }

        try {
            $response = Http::timeout(8)->get(self::API_BASE_URL.'/'.$resource, $query + ['key' => $key]);
        } catch (ConnectionException $e) {
            throw new YouTubeApiException('connection_failed', 'Layanan YouTube tidak dapat dihubungi. Coba lagi nanti.', $e);
        }

        if (! $response->successful()) {
            $reason = $response->json('error.errors.0.reason');
            if (in_array($reason, ['quotaExceeded', 'dailyLimitExceeded', 'rateLimitExceeded'], true)) {
                throw new YouTubeQuotaExceededException('Kuota YouTube Data API telah habis.');
            }

            throw new YouTubeApiException(
                is_string($reason) ? $reason : 'api_error',
                'YouTube gagal memvalidasi video. Coba lagi nanti.',
            );
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new YouTubeApiException('invalid_response', 'Respons YouTube tidak valid.');
        }

        return $data;
    }

    private function durationSeconds(mixed $duration): ?int
    {
        if (! is_string($duration) || ! str_starts_with($duration, 'P')) {
            return null;
        }

        try {
            $interval = new DateInterval($duration);
        } catch (\Exception) {
            return null;
        }

        return ($interval->days === false ? 0 : $interval->days * 86400)
            + ($interval->h * 3600)
            + ($interval->i * 60)
            + $interval->s;
    }
}
