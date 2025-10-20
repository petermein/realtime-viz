<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use App\Models\StreamVisual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_stream_config(): void
    {
        $stream = Stream::factory()->create([
            'name' => 'Test Stream',
            'slug' => 'test-stream',
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
                'amount' => ['required' => false],
            ],
            'settings' => [
                'refresh_interval' => 5000,
                'max_points' => 1000,
            ],
            'is_public' => true,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'stream_id',
                'stream_slug',
                'name',
                'capabilities',
                'settings',
                'is_public',
                'visuals',
            ])
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'name' => 'Test Stream',
                'capabilities' => [
                    'source_location' => ['required' => true],
                    'destination_location' => ['required' => true],
                    'amount' => ['required' => false],
                ],
                'settings' => [
                    'refresh_interval' => 5000,
                    'max_points' => 1000,
                ],
                'is_public' => true,
            ]);
    }

    public function test_config_includes_active_visuals(): void
    {
        $stream = Stream::factory()->create();
        
        // Create active visuals
        $activeVisual1 = StreamVisual::factory()->create([
            'stream_id' => $stream->id,
            'is_active' => true,
            'visual_type' => 'globe',
            'config' => ['radius' => 100, 'color' => 'blue'],
        ]);
        
        $activeVisual2 = StreamVisual::factory()->create([
            'stream_id' => $stream->id,
            'is_active' => true,
            'visual_type' => 'stats',
            'config' => ['show_totals' => true],
        ]);
        
        // Create inactive visual (should not be included)
        StreamVisual::factory()->create([
            'stream_id' => $stream->id,
            'is_active' => false,
            'visual_type' => 'chart',
            'config' => ['type' => 'line'],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $visuals = $responseData['visuals'];
        
        $this->assertCount(2, $visuals);
        
        // Check that only active visuals are included
        $visualIds = collect($visuals)->pluck('id')->toArray();
        $this->assertContains($activeVisual1->id, $visualIds);
        $this->assertContains($activeVisual2->id, $visualIds);
        
        // Check visual structure
        $this->assertArrayHasKey('id', $visuals[0]);
        $this->assertArrayHasKey('type', $visuals[0]);
        $this->assertArrayHasKey('config', $visuals[0]);
    }

    public function test_config_returns_empty_visuals_when_none_exist(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'visuals' => [],
            ]);
    }

    public function test_config_returns_empty_visuals_when_all_inactive(): void
    {
        $stream = Stream::factory()->create();
        
        // Create only inactive visuals
        StreamVisual::factory()->create([
            'stream_id' => $stream->id,
            'is_active' => false,
            'visual_type' => 'globe',
            'config' => ['radius' => 100],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'visuals' => [],
            ]);
    }

    public function test_config_handles_complex_capabilities(): void
    {
        $complexCapabilities = [
            'source_location' => [
                'required' => true,
                'validation' => [
                    'lat' => 'required|numeric|between:-90,90',
                    'lng' => 'required|numeric|between:-180,180',
                    'label' => 'string|max:255',
                ],
            ],
            'destination_location' => [
                'required' => true,
                'validation' => [
                    'lat' => 'required|numeric|between:-90,90',
                    'lng' => 'required|numeric|between:-180,180',
                    'label' => 'string|max:255',
                ],
            ],
            'amount' => [
                'required' => false,
                'validation' => [
                    'value' => 'numeric|min:0',
                    'currency' => 'string|size:3',
                ],
            ],
            'metadata' => [
                'required' => false,
                'validation' => 'array',
            ],
        ];

        $stream = Stream::factory()->create([
            'capabilities' => $complexCapabilities,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'capabilities' => $complexCapabilities,
            ]);
    }

    public function test_config_handles_complex_settings(): void
    {
        $complexSettings = [
            'display' => [
                'refresh_interval' => 5000,
                'max_points' => 1000,
                'animation_speed' => 1.5,
            ],
            'filters' => [
                'date_range' => [
                    'enabled' => true,
                    'default_days' => 7,
                ],
                'amount_threshold' => [
                    'enabled' => false,
                    'min_value' => 0,
                ],
            ],
            'notifications' => [
                'email_alerts' => true,
                'webhook_url' => 'https://example.com/webhook',
            ],
        ];

        $stream = Stream::factory()->create([
            'settings' => $complexSettings,
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'settings' => $complexSettings,
            ]);
    }

    public function test_config_handles_empty_capabilities_and_settings(): void
    {
        $stream = Stream::factory()->create([
            'capabilities' => [],
            'settings' => [],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'capabilities' => [],
                'settings' => [],
            ]);
    }

    public function test_cannot_fetch_config_for_nonexistent_stream(): void
    {
        $response = $this->getJson('/api/streams/nonexistent-stream/config');

        $response->assertStatus(404);
    }

    public function test_config_response_includes_correct_stream_identifiers(): void
    {
        $stream = Stream::factory()->create([
            'name' => 'Unique Stream Name',
            'slug' => 'unique-stream-slug',
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'name' => 'Unique Stream Name',
            ]);
    }

    public function test_config_handles_boolean_values_correctly(): void
    {
        $stream = Stream::factory()->create([
            'is_public' => false,
            'settings' => [
                'enabled' => true,
                'debug_mode' => false,
                'notifications' => true,
            ],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200)
            ->assertJson([
                'stream_id' => $stream->id,
                'stream_slug' => $stream->slug,
                'is_public' => false,
                'settings' => [
                    'enabled' => true,
                    'debug_mode' => false,
                    'notifications' => true,
                ],
            ]);
    }

    public function test_visual_config_preserves_data_types(): void
    {
        $stream = Stream::factory()->create();
        
        StreamVisual::factory()->create([
            'stream_id' => $stream->id,
            'is_active' => true,
            'visual_type' => 'test',
            'config' => [
                'string_value' => 'test',
                'integer_value' => 42,
                'float_value' => 3.14159,
                'boolean_value' => true,
                'array_value' => ['a', 'b', 'c'],
                'object_value' => ['key' => 'value'],
            ],
        ]);

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200);
        
        $responseData = $response->json();
        $visual = $responseData['visuals'][0];
        $config = $visual['config'];
        
        $this->assertIsString($config['string_value']);
        $this->assertIsInt($config['integer_value']);
        $this->assertIsFloat($config['float_value']);
        $this->assertIsBool($config['boolean_value']);
        $this->assertIsArray($config['array_value']);
        $this->assertIsArray($config['object_value']);
    }
}
