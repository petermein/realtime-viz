<?php

namespace Database\Factories;

use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StreamEvent>
 */
class StreamEventFactory extends Factory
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
            'event_data' => [
                'source_location' => [
                    'lat' => $this->faker->latitude(),
                    'lng' => $this->faker->longitude(),
                    'label' => $this->faker->city(),
                ],
                'destination_location' => [
                    'lat' => $this->faker->latitude(),
                    'lng' => $this->faker->longitude(),
                    'label' => $this->faker->city(),
                ],
                'amount' => [
                    'value' => $this->faker->randomFloat(2, 1, 10000),
                    'currency' => $this->faker->randomElement(['USD', 'EUR', 'GBP']),
                ],
            ],
            'occurred_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
