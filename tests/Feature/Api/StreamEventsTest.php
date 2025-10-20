<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use App\Models\StreamEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_stream_events(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->getJson("/api/streams/{$stream->slug}/events");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stream_id',
                'stream_slug',
                'events',
                'total',
            ])
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'total' => 0,
            ]);
    }

    public function test_can_fetch_stream_events_with_existing_events(): void
    {
        $stream = Stream::factory()->create();
        
        // Create some stream events
        StreamEvent::factory()->count(3)->create([
            'stream_id' => $stream->id,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stream_id',
                'stream_slug',
                'events' => [
                    '*' => [
                        'id',
                        'data',
                        'occurred_at',
                    ],
                ],
                'total',
            ])
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'total' => 3,
            ]);

        $responseData = $response->json();
        $this->assertCount(3, $responseData['events']);
    }

    public function test_can_fetch_stream_events_with_limit_parameter(): void
    {
        $stream = Stream::factory()->create();
        
        // Create 5 stream events
        StreamEvent::factory()->count(5)->create([
            'stream_id' => $stream->id,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events?limit=3");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'total' => 3,
            ]);

        $responseData = $response->json();
        $this->assertCount(3, $responseData['events']);
    }

    public function test_limit_parameter_is_capped_at_maximum(): void
    {
        $stream = Stream::factory()->create();
        
        // Create 5 stream events
        StreamEvent::factory()->count(5)->create([
            'stream_id' => $stream->id,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events?limit=2000");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'total' => 5, // Should return all 5 events, not 1000
            ]);

        $responseData = $response->json();
        $this->assertCount(5, $responseData['events']);
    }

    public function test_events_are_returned_in_recent_order(): void
    {
        $stream = Stream::factory()->create();
        
        // Create events with specific timestamps
        $event1 = StreamEvent::factory()->create([
            'stream_id' => $stream->id,
            'occurred_at' => now()->subMinutes(10),
        ]);
        
        $event2 = StreamEvent::factory()->create([
            'stream_id' => $stream->id,
            'occurred_at' => now()->subMinutes(5),
        ]);
        
        $event3 = StreamEvent::factory()->create([
            'stream_id' => $stream->id,
            'occurred_at' => now(),
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $events = $responseData['events'];
        
        // Events should be in recent order (newest first)
        $this->assertEquals($event3->id, $events[0]['id']);
        $this->assertEquals($event2->id, $events[1]['id']);
        $this->assertEquals($event1->id, $events[2]['id']);
    }

    public function test_events_include_correct_data_structure(): void
    {
        $stream = Stream::factory()->create();
        
        $eventData = [
            'source_location' => [
                'lat' => 40.7128,
                'lng' => -74.0060,
                'label' => 'New York',
            ],
            'destination_location' => [
                'lat' => 51.5074,
                'lng' => -0.1278,
                'label' => 'London',
            ],
        ];

        $event = StreamEvent::factory()->create([
            'stream_id' => $stream->id,
            'event_data' => $eventData,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $returnedEvent = $responseData['events'][0];
        
        $this->assertEquals($event->id, $returnedEvent['id']);
        $this->assertEquals($eventData, $returnedEvent['data']);
        $this->assertArrayHasKey('occurred_at', $returnedEvent);
        $this->assertIsString($returnedEvent['occurred_at']);
    }

    public function test_cannot_fetch_events_for_nonexistent_stream(): void
    {
        $response = $this->getJson('/api/streams/nonexistent-stream/events');

        $response->assertStatus(404);
    }

    public function test_default_limit_is_100(): void
    {
        $stream = Stream::factory()->create();
        
        // Create 150 stream events
        StreamEvent::factory()->count(150)->create([
            'stream_id' => $stream->id,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events");

        $response->assertStatus(200)
            ->assertJson([
                'total' => 100, // Should default to 100
            ]);

        $responseData = $response->json();
        $this->assertCount(100, $responseData['events']);
    }

    public function test_can_fetch_events_with_zero_limit(): void
    {
        $stream = Stream::factory()->create();
        
        StreamEvent::factory()->count(3)->create([
            'stream_id' => $stream->id,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/events?limit=0");

        $response->assertStatus(200)
            ->assertJson([
                'total' => 0,
            ]);

        $responseData = $response->json();
        $this->assertCount(0, $responseData['events']);
    }
}
