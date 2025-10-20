<?php

namespace Database\Factories;

use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StreamStats>
 */
class StreamStatsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stream_id' => Stream::factory(),
            'event_count' => $this->faker->numberBetween(0, 10000),
            'last_event_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'aggregate_stats' => [
                'total_amount' => $this->faker->randomFloat(2, 1000, 100000),
                'average_amount' => $this->faker->randomFloat(2, 10, 1000),
                'unique_locations' => $this->faker->numberBetween(1, 100),
                'currency_breakdown' => [
                    'USD' => $this->faker->numberBetween(1000, 50000),
                    'EUR' => $this->faker->numberBetween(1000, 50000),
                    'GBP' => $this->faker->numberBetween(1000, 50000),
                ],
            ],
        ];
    }
}
