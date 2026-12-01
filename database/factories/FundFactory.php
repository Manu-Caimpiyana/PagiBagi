<?php

namespace Database\Factories;

use App\Models\Fund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fund>
 */
class FundFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Dana '.fake()->unique()->words(2, true);

        return [
            'code' => strtoupper(fake()->unique()->bothify('FND-2026-###')),
            'name' => $title,
            'type' => fake()->randomElement(['masjid', 'pagi_berbagi']),
            'description' => fake()->sentence(),
            'status' => 'active',
        ];
    }
}
