<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderPhoto>
 */
class ProviderPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'image_path' => 'provider-photos/test-'.fake()->uuid().'.jpg',
            'alt' => null,
            'sort_order' => 0,
        ];
    }
}
