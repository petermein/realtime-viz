<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SimulateDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'simulate:data 
                            {--count=10 : Number of datapoints to generate}
                            {--delay=1 : Delay between datapoints in seconds}
                            {--stream= : Stream slug to send data to (optional)}
                            {--type=globe : Type of data to generate (globe|stats)}
                            {--api-url=http://localhost : Base API URL}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulate data points for testing visualizations';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->option('count');
        $delay = (int) $this->option('delay');
        $streamSlug = $this->option('stream');
        $type = $this->option('type');
        $apiUrl = $this->option('api-url');

        $this->info("Starting data simulation...");
        $this->info("Type: {$type}");
        $this->info("Count: {$count}");
        $this->info("Delay: {$delay}s");
        $this->info("API URL: {$apiUrl}");

        // Get stream info
        $stream = $this->getStream($streamSlug, $type);
        if (!$stream) {
            $this->error('Failed to get stream information');
            return Command::FAILURE;
        }

        $this->info("Using stream: {$stream->name} ({$stream->slug})");
        $this->info("Note: Using demo API token for testing");

        // Generate and send data
        $this->generateData($stream, $count, $delay, $apiUrl, 'demo-api-token');

        $this->info('Data simulation completed!');
        return Command::SUCCESS;
    }

    private function getStream(?string $streamSlug, string $type): ?object
    {
        if ($streamSlug) {
            // For now, we'll assume the stream exists and create data for it
            // In a real scenario, you'd validate this via API
            return (object) ['slug' => $streamSlug, 'name' => 'Custom Stream'];
        }

        // Use default streams based on type
        $defaultStreams = [
            'globe' => 'transaction-globe',
            'stats' => 'signup-stats',
        ];

        $slug = $defaultStreams[$type] ?? 'transaction-globe';
        return (object) ['slug' => $slug, 'name' => ucfirst($type) . ' Stream'];
    }


    private function generateData(object $stream, int $count, int $delay, string $apiUrl, string $apiToken): void
    {
        $ingestUrl = "{$apiUrl}/api/streams/{$stream->slug}/ingest";

        for ($i = 1; $i <= $count; $i++) {
            $this->info("Generating datapoint {$i}/{$count}...");

            $data = $this->generateDataPoint($stream, $i);
            $success = $this->sendDataPoint($ingestUrl, $apiToken, $data);

            if ($success) {
                $this->info("✓ Datapoint {$i} sent successfully");
            } else {
                $this->error("✗ Failed to send datapoint {$i}");
            }

            if ($i < $count && $delay > 0) {
                $this->info("Waiting {$delay} seconds...");
                sleep($delay);
            }
        }
    }

    private function generateDataPoint(object $stream, int $index): array
    {
        // Determine data type based on stream slug
        if (str_contains($stream->slug, 'globe') || str_contains($stream->slug, 'transaction')) {
            return $this->generateGlobeDataPoint($index);
        }

        if (str_contains($stream->slug, 'stats') || str_contains($stream->slug, 'signup')) {
            return $this->generateStatsDataPoint($index);
        }

        // Fallback to globe data
        return $this->generateGlobeDataPoint($index);
    }

    private function generateGlobeDataPoint(int $index): array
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
            ['lat' => 19.4326, 'lng' => -99.1332, 'label' => 'Mexico City'],
            ['lat' => 39.9042, 'lng' => 116.4074, 'label' => 'Beijing'],
        ];

        $colors = ['#ff6600', '#00ff66', '#0066ff', '#ff0066', '#ffff00', '#ff00ff', '#00ffff', '#ff9900'];

        $source = $locations[array_rand($locations)];
        $destination = $locations[array_rand($locations)];

        // Make sure source and destination are different
        while ($source === $destination) {
            $destination = $locations[array_rand($locations)];
        }

        return [
            'source_location' => $source,
            'destination_location' => $destination,
            'amount' => [
                'value' => rand(100, 5000),
                'currency' => 'USD',
            ],
            'metadata' => [
                'transaction_id' => 'SIM-' . str_pad($index, 6, '0', STR_PAD_LEFT),
                'type' => 'simulation',
                'color' => $colors[array_rand($colors)],
                'timestamp' => now()->toISOString(),
            ],
        ];
    }

    private function generateStatsDataPoint(int $index): array
    {
        $metrics = [
            'user_signups' => ['min' => 1, 'max' => 5],
            'revenue' => ['min' => 50, 'max' => 500],
            'page_views' => ['min' => 1, 'max' => 10],
            'conversions' => ['min' => 1, 'max' => 3],
            'active_users' => ['min' => 10, 'max' => 100],
        ];

        $categories = ['organic', 'social', 'paid', 'referral', 'direct', 'email'];
        $sources = ['website', 'mobile_app', 'api', 'webhook'];

        $metric = array_rand($metrics);
        $range = $metrics[$metric];
        $value = rand($range['min'], $range['max']);

        return [
            'metric_name' => $metric,
            'value' => $value,
            'category' => $categories[array_rand($categories)],
            'metadata' => [
                'event_id' => 'SIM-' . str_pad($index, 6, '0', STR_PAD_LEFT),
                'source' => $sources[array_rand($sources)],
                'timestamp' => now()->toISOString(),
                'simulation' => true,
            ],
        ];
    }

    private function sendDataPoint(string $url, string $apiToken, array $data): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiToken}",
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($url, $data);

            return $response->successful();
        } catch (\Exception $e) {
            $this->error("HTTP Error: " . $e->getMessage());
            return false;
        }
    }
}