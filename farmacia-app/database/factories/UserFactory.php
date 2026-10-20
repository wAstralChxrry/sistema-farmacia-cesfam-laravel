<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\ChileanRut;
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
        $rutBody = (string) fake()->unique()->numberBetween(10_000_000, 25_000_000);

        return [
            'rut' => $rutBody.'-'.ChileanRut::checkDigit($rutBody),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'role' => UserRole::Vendedor,
            'is_active' => true,
            'email' => null,
            'email_verified_at' => null,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
