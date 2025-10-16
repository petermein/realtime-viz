<?php

declare(strict_types=1);

namespace App\Projections;

use App\Domain\Stream\DataPointReceived;
use App\Domain\Stream\StreamCreated;
use App\Events\StreamDataReceived;
use App\Models\StreamEvent;
use EventSauce\EventSourcing\Message;
use EventSauce\EventSourcing\MessageConsumer;
use Illuminate\Support\Facades\Event;

final class StreamEventsProjector implements MessageConsumer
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
        // Stream created - no projection needed for events table
    }

    public function handleDataPointReceived(DataPointReceived $event, Message $message): void
    {
        // Store event in projection
        StreamEvent::create([
            'stream_id' => $event->streamId,
            'event_data' => [
                'data' => $event->data,
                'capabilities' => $event->capabilities,
                'metadata' => $event->metadata,
            ],
            'occurred_at' => $event->timestamp,
        ]);

        // Broadcast real-time event
        Event::dispatch(new StreamDataReceived(
            streamId: $event->streamId,
            data: $event->data,
            capabilities: $event->capabilities,
            metadata: $event->metadata,
            timestamp: $event->timestamp,
        ));

        // Apply retention policy (keep last 1000 events)
        $this->applyRetentionPolicy($event->streamId);
    }

    private function applyRetentionPolicy(string $streamId): void
    {
        $eventCount = StreamEvent::where('stream_id', $streamId)->count();

        if ($eventCount > 1000) {
            StreamEvent::where('stream_id', $streamId)
                ->orderBy('occurred_at', 'asc')
                ->limit($eventCount - 1000)
                ->delete();
        }
    }
}
