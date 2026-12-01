<?php

namespace Database\Factories;

use App\Enums\Plan;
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
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'digest_frequency' => 'none',
            'is_staff' => false,
            'is_match_director' => false,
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

    public function staff(): static
    {
        return $this->state(fn (): array => [
            'is_staff' => true,
        ]);
    }

    public function matchDirector(): static
    {
        return $this->state(fn (): array => [
            'is_match_director' => true,
        ]);
    }

    public function mediaPartner(): static
    {
        return $this->state(fn (): array => [
            'is_media_partner' => true,
        ]);
    }

    /**
     * Pro-plan shooter — the entitlement is open-ended unless a caller
     * overrides `plan_expires_at` explicitly. Lets tests write
     * ->pro()->create() instead of fiddling with forceFill after the
     * fact. See HasPlan::isPro() for the gate this sets.
     */
    public function pro(): static
    {
        return $this->state(fn (): array => [
            'plan' => Plan::Pro->value,
            'plan_expires_at' => null,
        ]);
    }
}
