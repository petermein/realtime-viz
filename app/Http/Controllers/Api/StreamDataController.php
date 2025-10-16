<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Stream;
use App\Models\StreamEvent;
use App\Models\StreamStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StreamDataController extends Controller
{
    public function events(Request $request, string $streamSlug): JsonResponse
    {
        $stream = Stream::where('slug', $streamSlug)->firstOrFail();

        $limit = min($request->input('limit', 100), 1000);

        $events = StreamEvent::where('stream_id', $stream->id)
            ->recent($limit)
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'data' => $event->event_data,
                'occurred_at' => $event->occurred_at->toISOString(),
            ]);

        return response()->json([
            'stream_id' => $stream->id,
            'stream_slug' => $stream->slug,
            'events' => $events,
            'total' => $events->count(),
        ]);
    }

    public function stats(Request $request, string $streamSlug): JsonResponse
    {
        $stream = Stream::where('slug', $streamSlug)->firstOrFail();

        $stats = StreamStats::where('stream_id', $stream->id)->first();

        if (! $stats) {
            return response()->json([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 0,
                'last_event_at' => null,
                'aggregate_stats' => [],
            ]);
        }

        return response()->json([
            'stream_id' => $stream->id,
            'stream_slug' => $stream->slug,
            'event_count' => $stats->event_count,
            'last_event_at' => $stats->last_event_at?->toISOString(),
            'aggregate_stats' => $stats->aggregate_stats,
        ]);
    }

    public function config(Request $request, string $streamSlug): JsonResponse
    {
        $stream = Stream::where('slug', $streamSlug)->firstOrFail();

        return response()->json([
            'stream_id' => $stream->id,
            'stream_slug' => $stream->slug,
            'name' => $stream->name,
            'capabilities' => $stream->capabilities,
            'settings' => $stream->settings,
            'is_public' => $stream->is_public,
            'visuals' => $stream->visuals()->where('is_active', true)->get()->map(fn ($visual) => [
                'id' => $visual->id,
                'type' => $visual->visual_type,
                'config' => $visual->config,
            ]),
        ]);
    }
}
