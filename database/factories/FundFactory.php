<?php

namespace Database\Factories;

use App\Models\Fund;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
        $title = 'Campaign '.fake()->unique()->words(3, true);

        return [
            'code' => strtoupper(fake()->unique()->bothify('CMP-2026-###')),
            'name' => $title,
            'type' => 'campaign',
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'target_amount' => 5000000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => 'active',
            'cover_path' => null,
            'created_by' => null,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_note' => null,
        ];
    }
}
