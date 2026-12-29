<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Services\Media\MediaPlaybackDuration;
use App\Services\Media\VideoLinkService;
use App\Services\Media\YouTubeApiException;
use App\Services\Media\YouTubeDataService;
use App\Services\Media\YouTubeQuotaExceededException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class YouTubeController
{
    public function search(Request $request, YouTubeDataService $youtube, MediaPlaybackDuration $duration): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'category' => ['required', 'in:video,music'],
        ]);
        $creator = Creator::where('username', $data['username'])->firstOrFail();
        abort_unless($duration->isEnabled($creator, $data['category']), 422, 'Fitur media ini sedang dinonaktifkan oleh kreator.');

        try {
            $results = array_values(array_filter(
                $youtube->search($data['q']),
                fn (array $video): bool => ! $duration->isBlacklisted($creator, $video, $data['q']),
            ));
        } catch (YouTubeQuotaExceededException $e) {
            return response()->json([
                'message' => 'Kuota pencarian YouTube hari ini habis. Silakan gunakan tab Tempel Link.',
                'fallback' => 'paste_link',
            ], 429);
        } catch (YouTubeApiException $e) {
            Log::warning('youtube.search.unavailable', ['reason' => $e->reason]);
            report($e);

            return response()->json([
                'message' => $e->reason === 'key_missing'
                    ? 'Pencarian dan validasi YouTube belum dikonfigurasi.'
                    : $e->getMessage(),
            ], 503);
        }

        return response()->json([
            'data' => $results,
            'minimum_amount' => $duration->minimumAmount($creator, $data['category']),
            'rate_amount' => (int) $creator->media_rate_amount,
            'rate_seconds' => (int) $creator->media_rate_seconds,
            'min_seconds' => (int) $creator->media_min_seconds,
            'max_seconds' => (int) $creator->media_max_seconds,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function inspect(
        Request $request,
        VideoLinkService $links,
        YouTubeDataService $youtube,
        MediaPlaybackDuration $duration,
    ): JsonResponse {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'video_url' => ['required', 'string', 'max:500'],
            'category' => ['required', 'in:video,music'],
        ]);
        $creator = Creator::where('username', $data['username'])->firstOrFail();
        abort_unless($duration->isEnabled($creator, $data['category']), 422, 'Fitur media ini sedang dinonaktifkan oleh kreator.');

        try {
            $parsed = $links->parse($data['video_url']);
            if ($parsed['provider'] !== 'youtube' || $parsed['embed_url'] === null) {
                return response()->json(['message' => 'Tempel URL video YouTube yang valid.'], 422);
            }

            $videoId = basename((string) parse_url($parsed['embed_url'], PHP_URL_PATH));
            $video = $youtube->video($videoId);
        } catch (YouTubeQuotaExceededException $e) {
            return response()->json(['message' => 'Kuota YouTube Data API telah habis; video tempel tidak dapat divalidasi saat ini.'], 429);
        } catch (YouTubeApiException $e) {
            Log::warning('youtube.inspect.unavailable', ['reason' => $e->reason]);
            report($e);

            return response()->json(['message' => $e->getMessage()], $e->reason === 'video_unavailable' ? 422 : 503);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($duration->isBlacklisted($creator, $video)) {
            return response()->json(['message' => 'Video ini tidak diizinkan oleh kreator.'], 422);
        }

        return response()->json([
            'data' => $video,
            'minimum_amount' => $duration->minimumAmount($creator, $data['category']),
            'rate_amount' => (int) $creator->media_rate_amount,
            'rate_seconds' => (int) $creator->media_rate_seconds,
            'min_seconds' => (int) $creator->media_min_seconds,
            'max_seconds' => (int) $creator->media_max_seconds,
        ])->header('Cache-Control', 'no-store, private');
    }
}
