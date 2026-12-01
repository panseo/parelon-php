<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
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
            'name' => fake()->firstName(),
            'surname' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'codice_fiscale' => null,
            'password' => static::$password ??= Hash::make('password'),
            'invite_code' => null,
            'invite_code_expiry' => null,
            'activated_at' => now(),
            'is_admin' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the member has not yet activated their account.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'password' => Hash::make(Str::random(32)),
            'invite_code' => Str::random(40),
            'invite_code_expiry' => now()->addDays(7),
            'activated_at' => null,
        ]);
    }

    /**
     * Indicate that the member is an administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
        ]);
    }
}
