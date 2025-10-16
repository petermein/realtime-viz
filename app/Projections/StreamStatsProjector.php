<?php

declare(strict_types=1);

namespace App\Projections;

use App\Domain\Stream\DataPointReceived;
use App\Domain\Stream\StreamCreated;
use App\Models\StreamStats;
use EventSauce\EventSourcing\Message;
use EventSauce\EventSourcing\MessageConsumer;

final class StreamStatsProjector implements MessageConsumer
{
    public function handle(Message $message): void
    {
        $event = $message->payload();

        match ($event::class) {
            StreamCreated::class => $this->handleStreamCreated($event, $message),
            DataPointReceived::class => $this->handleDataPointReceived($event, $message),
            default => null,
        };
    }

    public function handleStreamCreated(StreamCreated $event, Message $message): void
    {
        StreamStats::create([
            'stream_id' => $event->streamId,
            'event_count' => 0,
            'last_event_at' => null,
            'aggregate_stats' => [],
        ]);
    }

    public function handleDataPointReceived(DataPointReceived $event, Message $message): void
    {
        $stats = StreamStats::where('stream_id', $event->streamId)->first();

        if (! $stats) {
            $stats = StreamStats::create([
                'stream_id' => $event->streamId,
                'event_count' => 0,
                'last_event_at' => null,
                'aggregate_stats' => [],
            ]);
        }

        $stats->increment('event_count');
        $stats->update([
            'last_event_at' => $event->timestamp,
            'aggregate_stats' => $this->updateAggregateStats($stats->aggregate_stats, $event),
        ]);
    }

    private function updateAggregateStats(array $currentStats, DataPointReceived $event): array
    {
        // Update capability-specific aggregations
        foreach ($event->capabilities as $capability => $value) {
            if (! isset($currentStats[$capability])) {
                $currentStats[$capability] = [];
            }

            // Count occurrences
            if (! isset($currentStats[$capability]['count'])) {
                $currentStats[$capability]['count'] = 0;
            }
            $currentStats[$capability]['count']++;

            // Sum numeric values
            if (is_numeric($value)) {
                if (! isset($currentStats[$capability]['sum'])) {
                    $currentStats[$capability]['sum'] = 0;
                }
                $currentStats[$capability]['sum'] += $value;
            }

            // Track unique values
            if (! isset($currentStats[$capability]['unique_values'])) {
                $currentStats[$capability]['unique_values'] = [];
            }
            $currentStats[$capability]['unique_values'][(string) $value] = true;
        }

        return $currentStats;
    }
}
