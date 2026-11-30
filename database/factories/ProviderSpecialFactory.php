<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderSpecial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderSpecial>
 */
class ProviderSpecialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'external_url' => null,
            'image_path' => null,
            'published_at' => now(),
            'boosted_until' => null,
            'expires_at' => null,
            'created_by' => null,
        ];
    }

    public function boosted(): static
    {
        return $this->state(fn (): array => [
            'published_at' => now(),
            'boosted_until' => now()->addHours(ProviderSpecial::DEFAULT_BOOST_HOURS),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'published_at' => null,
            'boosted_until' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'published_at' => now()->subDays(10),
            'expires_at' => now()->subDay(),
        ]);
    }
}
