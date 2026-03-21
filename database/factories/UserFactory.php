<?php

namespace Database\Factories;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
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
        $email = fake()->unique()->safeEmail();
        $phoneNumber = fake()->unique()->e164PhoneNumber();

        return [
            'name' => fake()->name(),
            'email' => $email,
            'normalized_email' => str($email)->lower()->value(),
            'phone_number' => $phoneNumber,
            'normalized_phone_number' => preg_replace('/\D+/', '', $phoneNumber),
            'locale' => 'he',
            'role' => UserRole::User,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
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

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Admin,
        ]);
    }

    public function support(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Support,
        ]);
    }

    public function delivery(): static
    {
        return $this->state(fn (): array => [
            'persona_type' => PersonaType::Delivery,
        ]);
    }

    public function business(): static
    {
        return $this->state(fn (): array => [
            'persona_type' => PersonaType::Business,
        ]);
    }
}
