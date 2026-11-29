<?php

namespace App\Http\Controllers;

use App\Services\RssNewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsFeedController extends Controller
{
    public function __invoke(RssNewsService $news): JsonResponse
    {
        $result = $news->latest();

        return response()->json($result, $result['ok'] ? 200 : 502);
    }

    public function refresh(Request $request, RssNewsService $news): JsonResponse|RedirectResponse
    {
        $result = $news->refresh();
        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 502);
        }

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['ok'] ? 'News feed refreshed.' : $result['message']
        );
    }
}
