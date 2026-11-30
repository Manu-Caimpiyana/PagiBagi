<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => null,
            'nis' => fake()->unique()->numerify('12######'),
            'nip' => null,
            'password' => static::$password ??= Hash::make('password123'),
            'role' => 'siswa',
            'phone' => fake()->numerify('08##########'),
            'avatar_path' => null,
            'rayon_id' => null,
            'rombel_id' => null,
            'is_active' => true,
            'must_change_password' => true,
            'show_on_leaderboard' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function sekretaris(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'sekretaris',
        ]);
    }

    public function guruPj(): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => fake()->unique()->safeEmail(),
            'nis' => null,
            'nip' => fake()->unique()->numerify('198#############'),
            'role' => 'guru_pj',
            'must_change_password' => false,
        ]);
    }

    public function kepalaSekolah(): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => fake()->unique()->safeEmail(),
            'nis' => null,
            'nip' => fake()->unique()->numerify('197#############'),
            'role' => 'kepala_sekolah',
            'must_change_password' => false,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
