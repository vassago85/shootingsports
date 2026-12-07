<?php

namespace Database\Factories;

use App\Enums\ClubPlan;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VerificationState;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Rifle Club';

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'name' => $name,
            'short_name' => fake()->optional()->lexify('????'),
            'type' => OrganisationType::Club,
            'province' => fake()->randomElement(Province::cases()),
            'town' => fake()->city(),
            'email' => fake()->companyEmail(),
            // Deterministic SA format instead of Faker's phoneNumber(),
            // which randomly emits dots or "x1234" extensions that
            // Filament's TextInput::make('phone')->tel() rejects on
            // form re-validation, flaking any test that loads an
            // Organisation into the Desk edit form.
            'phone' => fake()->optional()->numerify('+27 ## ### ####'),
            'website_url' => fake()->optional()->url(),
            'description' => fake()->optional()->paragraph(),
            'accredited' => false,
            // `null` means "not asked yet". The Visitors badge is only
            // shown when the column is explicitly `true`, so leaving
            // factory rows as null keeps generated test data from
            // forging a "yes" signal that only a real admin should
            // give. Opt a factory row in with `->state(['visitors_welcome' => true])`.
            'visitors_welcome' => null,
            'status' => ListingStatus::Published,
            'verification_state' => VerificationState::Unconfirmed,
            'source' => ListingSource::Staff,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'verification_state' => VerificationState::Verified,
            'last_verified_at' => now(),
        ]);
    }

    public function clubPlan(): static
    {
        return $this->state(fn (): array => [
            'plan' => ClubPlan::Club,
            'plan_expires_at' => now()->addYear(),
            'plan_cancelled_at' => null,
        ]);
    }
}
