<?php

namespace Tests\Unit\Domain;

use App\Domain\Stream\DataPointReceived;
use App\Domain\Stream\StreamAggregateRoot;
use App\Domain\Stream\StreamCreated;
use App\Domain\Stream\VisualAttached;
use App\Domain\Stream\VisualDetached;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

class StreamAggregateRootTest extends TestCase
{
    public function test_can_create_stream(): void
    {
        $streamId = Uuid::uuid7();
        $tenantId = 'test-tenant-id';
        $name = 'Test Stream';
        $capabilities = [
            'source_location' => ['required' => true],
            'destination_location' => ['required' => true],
        ];

        $stream = StreamAggregateRoot::create($streamId, $tenantId, $name, $capabilities);

        $this->assertEquals($streamId->toString(), $stream->aggregateRootId()->toString());
        $this->assertEquals($tenantId, $stream->getTenantId());
        $this->assertEquals($name, $stream->getName());
        $this->assertEquals($capabilities, $stream->getCapabilities());
    }

    public function test_can_receive_data_point(): void
    {
        $stream = $this->createTestStream();

        $data = ['test' => 'data'];
        $capabilities = [
            'source_location' => ['lat' => 40.7128, 'lng' => -74.0060],
        ];
        $metadata = ['test' => true];
        $timestamp = new \DateTimeImmutable;

        $stream->receiveDataPoint($data, $capabilities, $metadata, $timestamp);

        $events = $stream->releaseEvents();
        $this->assertCount(2, $events); // StreamCreated + DataPointReceived

        $dataPointEvent = $events[1];
        $this->assertInstanceOf(DataPointReceived::class, $dataPointEvent);
        $this->assertEquals($data, $dataPointEvent->data);
        $this->assertEquals($capabilities, $dataPointEvent->capabilities);
        $this->assertEquals($metadata, $dataPointEvent->metadata);
    }

    public function test_can_attach_visual(): void
    {
        $stream = $this->createTestStream();

        $visualType = 'globe';
        $config = ['color' => 'blue'];

        $stream->attachVisual($visualType, $config);

        $events = $stream->releaseEvents();
        $this->assertCount(2, $events); // StreamCreated + VisualAttached

        $visualEvent = $events[1];
        $this->assertInstanceOf(VisualAttached::class, $visualEvent);
        $this->assertEquals($visualType, $visualEvent->visualType);
        $this->assertEquals($config, $visualEvent->config);

        $this->assertCount(1, $stream->getVisuals());
        $this->assertEquals($visualType, $stream->getVisuals()[0]['type']);
        $this->assertEquals($config, $stream->getVisuals()[0]['config']);
    }

    public function test_can_detach_visual(): void
    {
        $stream = $this->createTestStream();

        // First attach a visual
        $stream->attachVisual('globe', ['color' => 'blue']);
        $attachEvents = $stream->releaseEvents();

        // Get the visual ID from the attach event
        $attachEvent = $attachEvents[1]; // VisualAttached is the second event
        $this->assertInstanceOf(VisualAttached::class, $attachEvent);
        $visualId = $attachEvent->visualId;

        // Then detach it using the same visual ID
        $stream->detachVisual($visualId);

        $detachEvents = $stream->releaseEvents();
        $this->assertCount(1, $detachEvents);

        $detachEvent = $detachEvents[0];
        $this->assertInstanceOf(VisualDetached::class, $detachEvent);
        $this->assertEquals($visualId, $detachEvent->visualId);
    }

    private function createTestStream(): StreamAggregateRoot
    {
        return StreamAggregateRoot::create(
            Uuid::uuid7(),
            'test-tenant-id',
            'Test Stream',
            ['test' => 'capability']
        );
    }
}
