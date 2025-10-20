<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StreamIngestTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_ingest_data_with_valid_api_token(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
                'amount' => ['required' => false],
            ],
        ]);

        $data = [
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
            'amount' => [
                'value' => 1000,
                'currency' => 'USD',
            ],
            'metadata' => [
                'test' => true,
            ],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", $data);

        $response->assertStatus(202)
            ->assertJson([
                'status' => 'accepted',
                'message' => 'Data point received successfully',
            ]);
    }

    public function test_cannot_ingest_data_without_api_token(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->postJson("/api/streams/{$stream->slug}/ingest", []);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'API token required',
            ]);
    }

    public function test_cannot_ingest_data_with_invalid_api_token(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", []);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Invalid API token',
            ]);
    }

    public function test_cannot_ingest_data_missing_required_capabilities(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
            ],
        ]);

        $data = [
            'source_location' => [
                'lat' => 40.7128,
                'lng' => -74.0060,
            ],
            // Missing destination_location
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", $data);

        $response->assertStatus(400);
    }

    public function test_can_ingest_data_with_optional_capabilities(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
                'amount' => ['required' => false],
            ],
        ]);

        $data = [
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
            // amount is optional, so we can omit it
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", $data);

        $response->assertStatus(202)
            ->assertJson([
                'status' => 'accepted',
                'message' => 'Data point received successfully',
            ]);
    }

    public function test_can_ingest_data_with_metadata(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
            'capabilities' => [
                'source_location' => ['required' => true],
            ],
        ]);

        $data = [
            'source_location' => [
                'lat' => 40.7128,
                'lng' => -74.0060,
                'label' => 'New York',
            ],
            'metadata' => [
                'user_id' => 123,
                'session_id' => 'abc-123',
                'custom_field' => 'test_value',
            ],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", $data);

        $response->assertStatus(202)
            ->assertJson([
                'status' => 'accepted',
                'message' => 'Data point received successfully',
            ]);
    }

    public function test_cannot_ingest_data_to_nonexistent_stream(): void
    {
        $tenant = Tenant::factory()->create();

        $data = [
            'source_location' => [
                'lat' => 40.7128,
                'lng' => -74.0060,
            ],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson('/api/streams/nonexistent-stream/ingest', $data);

        $response->assertStatus(404);
    }

    public function test_can_ingest_data_with_empty_metadata(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
            'capabilities' => [
                'source_location' => ['required' => true],
            ],
        ]);

        $data = [
            'source_location' => [
                'lat' => 40.7128,
                'lng' => -74.0060,
            ],
            'metadata' => [],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$tenant->api_token,
            'Content-Type' => 'application/json',
        ])->postJson("/api/streams/{$stream->slug}/ingest", $data);

        $response->assertStatus(202)
            ->assertJson([
                'status' => 'accepted',
                'message' => 'Data point received successfully',
            ]);
    }
}
