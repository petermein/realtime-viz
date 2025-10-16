<?php

declare(strict_types=1);

namespace App\Domain\Stream;

use EventSauce\EventSourcing\AggregateRoot;
use EventSauce\EventSourcing\AggregateRootBehaviour;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

final class StreamAggregateRoot implements AggregateRoot
{
    use AggregateRootBehaviour;

    private string $tenantId;

    private string $name;

    private array $capabilities = [];

    private array $visuals = [];

    public static function create(
        UuidInterface $streamId,
        string $tenantId,
        string $name,
        array $capabilities,
    ): self {
        $aggregateRootId = StreamAggregateRootId::fromUuid($streamId);
        $stream = new self($aggregateRootId);

        $stream->recordThat(new StreamCreated(
            streamId: $streamId->toString(),
            tenantId: $tenantId,
            name: $name,
            capabilities: $capabilities,
        ));

        return $stream;
    }

    public function receiveDataPoint(
        array $data,
        array $capabilities,
        array $metadata,
        \DateTimeImmutable $timestamp,
    ): void {
        $this->recordThat(new DataPointReceived(
            streamId: $this->aggregateRootId->toString(),
            data: $data,
            capabilities: $capabilities,
            metadata: $metadata,
            timestamp: $timestamp,
        ));
    }

    public function attachVisual(string $visualType, array $config): void
    {
        $visualId = Uuid::uuid7()->toString();
        $this->recordThat(new VisualAttached(
            streamId: $this->aggregateRootId->toString(),
            visualId: $visualId,
            visualType: $visualType,
            config: $config,
        ));
    }

    public function detachVisual(string $visualId): void
    {
        $this->recordThat(new VisualDetached(
            streamId: $this->aggregateRootId->toString(),
            visualId: $visualId,
        ));
    }

    protected function applyStreamCreated(StreamCreated $event): void
    {
        $this->tenantId = $event->tenantId;
        $this->name = $event->name;
        $this->capabilities = $event->capabilities;
    }

    protected function applyDataPointReceived(DataPointReceived $event): void
    {
        // Data point received - no state change needed
    }

    protected function applyVisualAttached(VisualAttached $event): void
    {
        $this->visuals[] = [
            'id' => $event->visualId,
            'type' => $event->visualType,
            'config' => $event->config,
        ];
    }

    protected function applyVisualDetached(VisualDetached $event): void
    {
        $this->visuals = array_filter(
            $this->visuals,
            fn ($visual) => $visual['id'] !== $event->visualId,
        );
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function getVisuals(): array
    {
        return $this->visuals;
    }
}
