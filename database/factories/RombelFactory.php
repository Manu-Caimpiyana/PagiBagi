<?php

namespace Database\Factories;

use App\Models\Rombel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rombel>
 */
class RombelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->randomElement([10, 11, 12]);
        $major = fake()->randomElement(['PPLG', 'TJKT', 'DKV', 'PMN']);
        $group = fake()->unique()->numberBetween(1, 99);

        return [
            'name' => "{$major} {$grade}-{$group}",
            'academic_year' => '2026/2027',
            'grade_level' => $grade,
            'is_active' => true,
        ];
    }
}
