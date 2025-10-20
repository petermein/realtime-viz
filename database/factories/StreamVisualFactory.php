<?php

namespace Database\Factories;

use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StreamVisual>
 */
class StreamVisualFactory extends Factory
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
            'visual_type' => $this->faker->randomElement(['globe', 'stats', 'chart', 'map']),
            'config' => [
                'radius' => $this->faker->numberBetween(50, 200),
                'color' => $this->faker->hexColor(),
                'show_labels' => $this->faker->boolean(),
                'animation_speed' => $this->faker->randomFloat(1, 0.5, 3.0),
            ],
            'is_active' => $this->faker->boolean(80), // 80% chance of being active
        ];
    }

    /**
     * Create a globe visual
     */
    public function globe(): static
    {
        return $this->state(fn (array $attributes) => [
            'visual_type' => 'globe',
            'config' => [
                'radius' => 100,
                'color' => '#3B82F6',
                'show_labels' => true,
                'animation_speed' => 1.0,
            ],
        ]);
    }

    /**
     * Create a stats visual
     */
    public function stats(): static
    {
        return $this->state(fn (array $attributes) => [
            'visual_type' => 'stats',
            'config' => [
                'show_totals' => true,
                'show_averages' => true,
                'show_trends' => false,
                'refresh_interval' => 5000,
            ],
        ]);
    }
}
