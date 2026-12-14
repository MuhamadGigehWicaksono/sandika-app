<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nomor_induk' => fake()->unique()->numerify('3060#######'),
            'email' => fake()->unique()->userName().'@mhs.kampus.ac.id',
            'password' => static::$password ??= Hash::make('password123'),
            'peran' => 'mahasiswa',
            'alias_versi' => 1,
            'aktif' => true,
        ];
    }

    public function dosen(): static
    {
        return $this->state(fn () => [
            'nomor_induk' => fake()->unique()->numerify('06120#####'),
            'email' => fake()->unique()->userName().'@kampus.ac.id',
            'peran' => 'dosen',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['nomor_induk' => 'admin', 'email' => 'admin@sandika.test', 'peran' => 'admin']);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
