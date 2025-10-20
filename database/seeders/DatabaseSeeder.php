<?php

namespace Database\Seeders;

use App\Models\Stream;
use App\Models\StreamEvent;
use App\Models\StreamVisual;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Drop all existing data
        $this->command->info('Dropping all existing data...');

        // Delete in reverse dependency order to avoid foreign key constraints
        StreamEvent::query()->delete();
        StreamVisual::query()->delete();
        Stream::query()->delete();
        Tenant::query()->delete();
        User::query()->delete();

        $this->command->info('All existing data dropped successfully!');

        // Create test user
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Create sample tenant
        $tenant = Tenant::factory()->create([
            'name' => 'Demo Company',
        ]);

        // Create transaction globe stream
        $globeStream = Stream::factory()->globe()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Global Transaction Flow',
            'slug' => 'transaction-globe',
            'is_public' => true,
        ]);

        // Create stats stream
        $statsStream = Stream::factory()->stats()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Live Signup Statistics',
            'slug' => 'signup-stats',
            'is_public' => true,
        ]);

        // Add visuals to streams
        StreamVisual::create([
            'stream_id' => $globeStream->id,
            'visual_type' => 'globe',
            'config' => [
                'autoRotate' => true,
                'showParticles' => true,
                'arcHeight' => 0.3,
            ],
        ]);

        StreamVisual::create([
            'stream_id' => $statsStream->id,
            'visual_type' => 'stats',
            'config' => [
                'showCharts' => true,
                'timeWindow' => 300,
                'animationDuration' => 500,
            ],
        ]);

        // Generate sample events for globe stream
        $this->generateGlobeEvents($globeStream);

        // Generate sample events for stats stream
        $this->generateStatsEvents($statsStream);

        $this->command->info('Sample data created successfully!');
        $this->command->info('API Token for Demo Company: '.$tenant->api_token);
        $this->command->info('Globe Stream: /embed/'.$globeStream->slug);
        $this->command->info('Stats Stream: /embed/'.$statsStream->slug);
    }

    private function generateGlobeEvents(Stream $stream): void
    {
        $locations = [
            ['lat' => 40.7128, 'lng' => -74.0060, 'label' => 'New York'],
            ['lat' => 51.5074, 'lng' => -0.1278, 'label' => 'London'],
            ['lat' => 35.6762, 'lng' => 139.6503, 'label' => 'Tokyo'],
            ['lat' => 37.7749, 'lng' => -122.4194, 'label' => 'San Francisco'],
            ['lat' => 48.8566, 'lng' => 2.3522, 'label' => 'Paris'],
            ['lat' => -33.8688, 'lng' => 151.2093, 'label' => 'Sydney'],
            ['lat' => 55.7558, 'lng' => 37.6176, 'label' => 'Moscow'],
            ['lat' => -22.9068, 'lng' => -43.1729, 'label' => 'Rio de Janeiro'],
        ];

        $colors = ['#ff6600', '#00ff66', '#0066ff', '#ff0066', '#ffff00', '#ff00ff'];

        for ($i = 0; $i < 50; $i++) {
            $source = $locations[array_rand($locations)];
            $destination = $locations[array_rand($locations)];

            // Make sure source and destination are different
            while ($source === $destination) {
                $destination = $locations[array_rand($locations)];
            }

            StreamEvent::create([
                'stream_id' => $stream->id,
                'event_data' => [
                    'data' => ['transaction_id' => 'TXN-'.str_pad($i + 1, 6, '0', STR_PAD_LEFT)],
                    'capabilities' => [
                        'source_location' => $source,
                        'destination_location' => $destination,
                        'amount' => [
                            'value' => rand(100, 5000),
                            'currency' => 'USD',
                        ],
                    ],
                    'metadata' => [
                        'color' => $colors[array_rand($colors)],
                        'type' => 'transaction',
                    ],
                ],
                'occurred_at' => now()->subMinutes(rand(0, 1440)), // Random time in last 24 hours
            ]);
        }
    }

    private function generateStatsEvents(Stream $stream): void
    {
        $metrics = [
            'user_signups' => ['min' => 1, 'max' => 5],
            'revenue' => ['min' => 50, 'max' => 500],
            'page_views' => ['min' => 1, 'max' => 10],
            'conversions' => ['min' => 1, 'max' => 3],
        ];

        $categories = ['organic', 'social', 'paid', 'referral', 'direct'];

        for ($i = 0; $i < 100; $i++) {
            $metric = array_rand($metrics);
            $range = $metrics[$metric];
            $value = rand($range['min'], $range['max']);

            StreamEvent::create([
                'stream_id' => $stream->id,
                'event_data' => [
                    'data' => ['event_id' => 'EVT-'.str_pad($i + 1, 6, '0', STR_PAD_LEFT)],
                    'capabilities' => [
                        'metric_name' => $metric,
                        'value' => $value,
                        'category' => $categories[array_rand($categories)],
                    ],
                    'metadata' => [
                        'timestamp' => now()->subMinutes(rand(0, 1440))->toISOString(),
                        'source' => 'website',
                    ],
                ],
                'occurred_at' => now()->subMinutes(rand(0, 1440)),
            ]);
        }
    }
}
