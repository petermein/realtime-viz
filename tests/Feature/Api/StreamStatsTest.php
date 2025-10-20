<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use App\Models\StreamStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_stream_stats_when_no_stats_exist(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stream_id',
                'stream_slug',
                'event_count',
                'last_event_at',
                'aggregate_stats',
            ])
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 0,
                'last_event_at' => null,
                'aggregate_stats' => [],
            ]);
    }

    public function test_can_fetch_stream_stats_with_existing_stats(): void
    {
        $stream = Stream::factory()->create();
        
        $stats = StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 42,
            'last_event_at' => now()->subMinutes(5),
            'aggregate_stats' => [
                'total_amount' => 1000,
                'average_amount' => 23.81,
                'unique_locations' => 15,
            ],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stream_id',
                'stream_slug',
                'event_count',
                'last_event_at',
                'aggregate_stats',
            ])
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 42,
                'aggregate_stats' => [
                    'total_amount' => 1000,
                    'average_amount' => 23.81,
                    'unique_locations' => 15,
                ],
            ]);

        $responseData = $response->json();
        $this->assertNotNull($responseData['last_event_at']);
        $this->assertIsString($responseData['last_event_at']);
    }

    public function test_last_event_at_is_formatted_as_iso_string(): void
    {
        $stream = Stream::factory()->create();
        $lastEventAt = now()->subMinutes(10);
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 5,
            'last_event_at' => $lastEventAt,
            'aggregate_stats' => [],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $this->assertIsString($responseData['last_event_at']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $responseData['last_event_at']);
    }

    public function test_aggregate_stats_can_be_empty(): void
    {
        $stream = Stream::factory()->create();
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 10,
            'last_event_at' => now(),
            'aggregate_stats' => [],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 10,
                'aggregate_stats' => [],
            ]);
    }

    public function test_aggregate_stats_can_contain_complex_data(): void
    {
        $stream = Stream::factory()->create();
        
        $complexStats = [
            'financial' => [
                'total_amount' => 50000,
                'average_amount' => 1250,
                'currency_breakdown' => [
                    'USD' => 30000,
                    'EUR' => 15000,
                    'GBP' => 5000,
                ],
            ],
            'geographic' => [
                'unique_countries' => 25,
                'unique_cities' => 150,
                'most_active_region' => 'North America',
            ],
            'temporal' => [
                'events_per_hour' => 12.5,
                'peak_hour' => '14:00',
                'events_today' => 300,
            ],
        ];
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 1000,
            'last_event_at' => now(),
            'aggregate_stats' => $complexStats,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 1000,
                'aggregate_stats' => $complexStats,
            ]);
    }

    public function test_cannot_fetch_stats_for_nonexistent_stream(): void
    {
        $response = $this->getJson('/api/streams/nonexistent-stream/stats');

        $response->assertStatus(404);
    }

    public function test_stats_response_includes_correct_stream_identifiers(): void
    {
        $stream = Stream::factory()->create([
            'name' => 'Test Stream',
            'slug' => 'test-stream-slug',
        ]);
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 1,
            'last_event_at' => now(),
            'aggregate_stats' => ['test' => 'value'],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
            ]);
    }

    public function test_stats_response_handles_null_last_event_at(): void
    {
        $stream = Stream::factory()->create();
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 0,
            'last_event_at' => null,
            'aggregate_stats' => [],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'event_count' => 0,
                'last_event_at' => null,
                'aggregate_stats' => [],
            ]);
    }

    public function test_stats_response_preserves_numeric_types(): void
    {
        $stream = Stream::factory()->create();
        
        StreamStats::factory()->create([
            'stream_id' => $stream->id,
            'event_count' => 100,
            'last_event_at' => now(),
            'aggregate_stats' => [
                'integer_value' => 42,
                'float_value' => 3.14159,
                'zero_value' => 0,
                'negative_value' => -10,
            ],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/stats");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $aggregateStats = $responseData['aggregate_stats'];
        
        $this->assertIsInt($aggregateStats['integer_value']);
        $this->assertIsFloat($aggregateStats['float_value']);
        $this->assertIsInt($aggregateStats['zero_value']);
        $this->assertIsInt($aggregateStats['negative_value']);
    }
}
