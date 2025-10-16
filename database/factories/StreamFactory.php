<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Stream>
 */
class StreamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => $this->faker->words(3, true),
            'slug' => $this->faker->slug(),
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
                'amount' => ['required' => false],
            ],
            'settings' => [
                'retention_days' => 30,
                'max_events' => 1000,
            ],
            'is_public' => $this->faker->boolean(20), // 20% chance of being public
        ];
    }

    /**
     * Create a globe stream (with location capabilities)
     */
    public function globe(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Transaction Globe',
            'capabilities' => [
                'source_location' => ['required' => true],
                'destination_location' => ['required' => true],
                'amount' => ['required' => false],
            ],
        ]);
    }

    /**
     * Create a stats stream (with metric capabilities)
     */
    public function stats(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Live Statistics',
            'capabilities' => [
                'metric_name' => ['required' => true],
                'value' => ['required' => true],
                'category' => ['required' => false],
            ],
        ]);
    }
}
