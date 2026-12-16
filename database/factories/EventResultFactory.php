<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventResult>
 */
class EventResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => null,
            'display_name' => $this->faker->name(),
            'discipline_id' => null,
            'division' => 'Open',
            'placing' => $this->faker->numberBetween(1, 20),
            'field_size' => null,
            'score' => null,
        ];
    }

    public function forShooter(User $user): self
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
            'display_name' => $user->name,
        ]);
    }

    public function placed(int $placing, ?int $fieldSize = null): self
    {
        return $this->state(fn () => array_filter([
            'placing' => $placing,
            'field_size' => $fieldSize,
        ], fn ($v) => $v !== null));
    }
}
