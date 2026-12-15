<?php

namespace Database\Factories;

use App\Models\Organisation;
use App\Models\PartnerSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerSite>
 */
class PartnerSiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Pretoria Rifle & Pistol Club',
            'organisation_id' => Organisation::factory(),
            'key_id' => PartnerSite::generateKeyId(),
            'signing_secret' => PartnerSite::generateSecret(),
            'webhook_secret' => PartnerSite::generateSecret(),
            'webhook_url' => 'https://pretoriaprc.co.za/webhooks/shootingsports',
            'allowed_return_host' => 'pretoriaprc.co.za',
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
