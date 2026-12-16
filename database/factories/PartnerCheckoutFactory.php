<?php

namespace Database\Factories;

use App\Enums\PartnerCheckoutPurpose;
use App\Enums\PartnerCheckoutStatus;
use App\Models\Organisation;
use App\Models\PartnerCheckout;
use App\Models\PartnerSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartnerCheckout>
 */
class PartnerCheckoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'partner_site_id' => PartnerSite::factory(),
            'payee_organisation_id' => Organisation::factory(),
            'subaccount_code' => 'ACCT_'.fake()->bothify('????????'),
            'partner_reference' => 'PPRC-'.fake()->unique()->bothify('########'),
            'purpose' => PartnerCheckoutPurpose::Membership,
            'amount_cents' => 95000,
            'currency' => 'ZAR',
            'email' => fake()->safeEmail(),
            'customer_name' => fake()->name(),
            'return_url' => 'https://pretoriaprc.co.za/payments/card/return',
            'description' => 'PPRC membership renewal 2027',
            'public_token' => PartnerCheckout::generatePublicToken(),
            'status' => PartnerCheckoutStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => PartnerCheckoutStatus::Paid,
            'paid_at' => now(),
            'paystack_reference' => PartnerCheckout::generatePaystackReference(),
        ]);
    }
}
