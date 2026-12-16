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
     * Password default yang di-cache untuk mempercepat pembuatan data factory.
     */
    protected static ?string $password;

    /**
     * Definisi atribut default untuk model User (disesuaikan dengan skema KantinKuy).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'nomor_induk' => fake()->numerify('23010####'),
            'role' => User::ROLE_PEMBELI,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State khusus untuk membuat akun dengan role Admin/Dapur saat pengujian.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_induk' => fake()->numerify('ADM-####'),
            'role' => User::ROLE_ADMIN,
        ]);
    }
}
