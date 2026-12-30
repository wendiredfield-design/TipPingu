<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Media\YouTubeSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class YouTubeSearchController
{
    public function __invoke(Request $request, YouTubeSearchService $youtube): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $limit = max(1, min(10, (int) $request->query('limit', 6)));

        return response()->json($youtube->search($query, $limit));
    }
}
