<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_stream_config(): void
    {
        $stream = Stream::factory()->create([
            'name' => 'Test Stream',
            'slug' => 'test-stream',
            'capabilities' => [
                'source_location' => ['required' => true],
            ],
            'settings' => [
                'refresh_interval' => 5000,
            ],
            'is_public' => true,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'name' => 'Test Stream',
                'is_public' => true,
            ]);
    }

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
            ]);
    }

    public function test_can_fetch_stream_stats(): void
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
            ]);
    }
}
