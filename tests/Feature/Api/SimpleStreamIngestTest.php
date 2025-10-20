<?php

namespace Tests\Feature\Api;

use App\Models\Stream;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpleStreamIngestTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_tenant_and_stream(): void
    {
        $tenant = Tenant::factory()->create();
        $stream = Stream::factory()->create([
            'tenant_id' => $tenant->id,
        ]);

        $this->assertNotNull($tenant->api_token);
        $this->assertNotNull($stream->slug);
        $this->assertEquals($tenant->id, $stream->tenant_id);
    }

    public function test_can_make_api_request(): void
    {
        $stream = Stream::factory()->create();

        $response = $this->getJson("/api/streams/{$stream->slug}/config");

        $response->assertStatus(200);
    }
}
