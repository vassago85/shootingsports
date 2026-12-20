<?php

namespace Database\Seeders;

use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\VerificationState;
use App\Models\Discipline;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

/**
 * National bodies for air rifle shooting, taken from the public
 * federation sites on 20 December 2026. SAARA runs ISSF 10 m
 * Olympic and Sporter air rifle; SAFTAA runs WFTF-rules Field
 * Target and Hunter Field Target.
 *
 * @see https://www.saara.org.za/
 * @see https://www.saftaa.co.za/
 */
class SaaraAndSaftaaSeeder extends Seeder
{
    public function run(): void
    {
        $tenMetre = Discipline::query()->where('slug', '10m-air-rifle')->firstOrFail();
        $fieldTarget = Discipline::query()->where('slug', 'field-target')->firstOrFail();
        $hunterFieldTarget = Discipline::query()->where('slug', 'hunter-field-target')->firstOrFail();

        $saara = Organisation::query()->updateOrCreate(
            ['slug' => 'saara'],
            [
                'name' => 'South African Airgun Rifle Association',
                'short_name' => 'SAARA',
                'type' => OrganisationType::Association,
                'province' => null,
                'town' => null,
                'website_url' => 'https://www.saara.org.za/',
                'description' => 'National controlling body for air rifle shooting in South Africa, recognised by the South African Shooting Sport Confederation (SASSCo), the South African Sports Confederation and Olympic Committee (SASCOC) and Sport and Recreation South Africa (SRSA). Runs 10 m Olympic and 10 m Sporter air rifle at provincial and national level, with national championships every October.',
                'accredited' => true,
                'visitors_welcome' => null,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $saara->syncDisciplines([$tenMetre->id], $tenMetre->id);

        $saftaa = Organisation::query()->updateOrCreate(
            ['slug' => 'saftaa'],
            [
                'name' => 'South African Field Target Airgun Association',
                'short_name' => 'SAFTAA',
                'type' => OrganisationType::Association,
                'province' => null,
                'town' => null,
                'email' => 'saftaa.mail@gmail.com',
                'website_url' => 'https://www.saftaa.co.za/',
                'description' => 'National body for Field Target air rifle in South Africa, a member of the World Field Target Federation (WFTF). Shoots to the 12 ft-lb energy limit and the WFTF ruleset, on knock-down metal silhouettes from 9 to 50 metres. Eight affiliated clubs across Gauteng, North West and the Western Cape. SAFTAA publishes its own certified Range Officers and marshals.',
                'accredited' => true,
                'visitors_welcome' => null,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $saftaa->syncDisciplines(
            [$fieldTarget->id, $hunterFieldTarget->id],
            $fieldTarget->id,
        );
    }
}
