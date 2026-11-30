<?php

namespace Database\Factories;

use App\Models\Rayon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rayon>
 */
class RayonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Rayon '.fake()->unique()->city(),
            'code' => strtoupper(fake()->unique()->lexify('RYN-???')),
            'mentor_name' => fake()->name(),
        ];
    }
}
