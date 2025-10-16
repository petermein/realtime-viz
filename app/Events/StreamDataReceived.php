<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class StreamDataReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $streamId,
        public array $data,
        public array $capabilities,
        public array $metadata,
        public \DateTimeImmutable $timestamp,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("stream.{$this->streamId}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'stream_id' => $this->streamId,
            'data' => $this->data,
            'capabilities' => $this->capabilities,
            'metadata' => $this->metadata,
            'timestamp' => $this->timestamp->format('Y-m-d H:i:s.u'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'data.received';
    }
}

