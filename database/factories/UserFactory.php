<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory untuk PROFIL AKSES lokal (bukan master user).
 *
 * Identitas (nama/NIP/email) tidak disimpan di tabel `users` — dibaca live dari
 * db_user. Karena itu factory hanya mengisi kunci akses.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'must_change_password' => false,
        ];
    }

    /** Profil non-aktif (tidak bisa login). */
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
