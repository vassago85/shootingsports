<?php

namespace Database\Factories;

use App\Models\FirearmEnquiryUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirearmEnquiryUpdate>
 */
class FirearmEnquiryUpdateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'created_by' => null,
            'reference' => null,
            'status' => 'new',
            'body' => fake()->sentence(10),
            'recorded_at' => now(),
        ];
    }
}
