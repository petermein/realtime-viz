<?php

namespace Tests\Feature;

use App\Domain\Stream\DataPointReceived;
use App\Domain\Stream\StreamCreated;
use App\Models\Stream;
use App\Models\StreamEvent;
use App\Models\StreamStats;
use App\Models\Tenant;
use App\Projections\StreamEventsProjector;
use App\Projections\StreamStatsProjector;
use EventSauce\EventSourcing\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamProjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_stream_created_event_creates_stats_projection(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create(['tenant_id' => $tenant->id]);

        $event = new StreamCreated(
            streamId: $stream->id,
            tenantId: $tenant->id,
            name: $stream->name,
            capabilities: $stream->capabilities,
        );

        $message = new Message($event);
        $projector = new StreamStatsProjector;

        $projector->handle($message);

        $this->assertDatabaseHas('projections_stream_stats', [
            'stream_id' => $stream->id,
            'event_count' => 0,
            'last_event_at' => null,
        ]);
    }

    public function test_data_point_received_event_updates_projections(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create(['tenant_id' => $tenant->id]);

        // Create initial stats
        StreamStats::create([
            'stream_id' => $stream->id,
            'event_count' => 0,
            'last_event_at' => null,
            'aggregate_stats' => [],
        ]);

        $event = new DataPointReceived(
            streamId: $stream->id,
            data: ['test' => 'data'],
            capabilities: [
                'source_location' => ['lat' => 40.7128, 'lng' => -74.0060],
                'destination_location' => ['lat' => 51.5074, 'lng' => -0.1278],
            ],
            metadata: ['test' => true],
            timestamp: new \DateTimeImmutable,
        );

        $message = new Message($event);

        // Test events projector
        $eventsProjector = new StreamEventsProjector;
        $eventsProjector->handle($message);

        $this->assertDatabaseHas('projections_stream_events', [
            'stream_id' => $stream->id,
        ]);

        // Test stats projector
        $statsProjector = new StreamStatsProjector;
        $statsProjector->handle($message);

        $stats = StreamStats::where('stream_id', $stream->id)->first();
        $this->assertEquals(1, $stats->event_count);
        $this->assertNotNull($stats->last_event_at);
    }

    public function test_retention_policy_removes_old_events(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create(['tenant_id' => $tenant->id]);

        // Create more than 1000 events
        for ($i = 0; $i < 1001; $i++) {
            StreamEvent::create([
                'stream_id' => $stream->id,
                'event_data' => ['test' => $i],
                'occurred_at' => now()->subMinutes($i),
            ]);
        }

        $this->assertEquals(1001, StreamEvent::where('stream_id', $stream->id)->count());

        // Send one more event to trigger retention policy
        $event = new DataPointReceived(
            streamId: $stream->id,
            data: ['test' => 'data'],
            capabilities: [],
            metadata: [],
            timestamp: new \DateTimeImmutable,
        );

        $message = new Message($event);
        $projector = new StreamEventsProjector;
        $projector->handle($message);

        // Should now have exactly 1000 events
        $this->assertEquals(1000, StreamEvent::where('stream_id', $stream->id)->count());
    }

    public function test_aggregate_stats_are_calculated_correctly(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create(['tenant_id' => $tenant->id]);

        StreamStats::create([
            'stream_id' => $stream->id,
            'event_count' => 0,
            'last_event_at' => null,
            'aggregate_stats' => [],
        ]);

        // Send multiple events with numeric values
        for ($i = 1; $i <= 5; $i++) {
            $event = new DataPointReceived(
                streamId: $stream->id,
                data: ['test' => 'data'],
                capabilities: [
                    'amount' => $i * 100,
                    'metric_value' => $i,
                ],
                metadata: [],
                timestamp: new \DateTimeImmutable,
            );

            $message = new Message($event);
            $projector = new StreamStatsProjector;
            $projector->handle($message);
        }

        $stats = StreamStats::where('stream_id', $stream->id)->first();

        $this->assertEquals(5, $stats->event_count);
        $this->assertEquals(5, $stats->aggregate_stats['amount']['count']);
        $this->assertEquals(1500, $stats->aggregate_stats['amount']['sum']); // 100+200+300+400+500
        $this->assertEquals(5, $stats->aggregate_stats['metric_value']['count']);
        $this->assertEquals(15, $stats->aggregate_stats['metric_value']['sum']); // 1+2+3+4+5
    }
}
