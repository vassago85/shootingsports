<?php

namespace Database\Seeders;

use App\Enums\GeocodeSource;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Models\Discipline;
use App\Models\Organisation;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/**
 * Pretoria East Airgun Club (POLK — Pretoria Oos Luggeweer Klub),
 * from https://polk-hft.co.za/ on 20 December 2026. Hunter Field
 * Target course hosted at Sandonia Golf Club, 23 Reier Road,
 * Kameeldrift East, when the club is hosting. The coordinates
 * are the Sandonia Golf Club pin on Google Maps.
 */
class PretoriaEastAirgunClubSeeder extends Seeder
{
    public function run(): void
    {
        $hunterFieldTarget = Discipline::query()->where('slug', 'hunter-field-target')->firstOrFail();
        $fieldTarget = Discipline::query()->where('slug', 'field-target')->firstOrFail();

        $club = Organisation::query()->updateOrCreate(
            ['slug' => 'pretoria-east-airgun-club'],
            [
                'name' => 'Pretoria East Airgun Club',
                'short_name' => 'POLK',
                'type' => OrganisationType::Club,
                'province' => Province::Gauteng,
                'town' => 'Pretoria',
                'address' => '23 Reier Road, Kameeldrift East',
                'email' => 'info@polk.co.za',
                'phone' => '083 940 4006',
                'website_url' => 'https://polk-hft.co.za/',
                'description' => 'Pretoria East Airgun Club (POLK — Pretoria Oos Luggeweer Klub) shoots Hunter Field Target on a woodland course at Sandonia Golf Club in Kameeldrift East. HFT uses precision air rifles limited to 12 ft-lb, taken from standing, kneeling and prone positions at steel knock-down targets up to 42 m, with no scope adjustments once a course starts. The club hosts fun shoots that visitors are welcome to join to try the sport before committing to membership. Courses run up to 40 targets. Operating hours: Monday to Friday 10:00–16:30, Saturday and Sunday 08:00–13:00, public holidays 08:00–13:00.',
                'accredited' => false,
                'visitors_welcome' => true,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $club->syncDisciplines(
            [$hunterFieldTarget->id, $fieldTarget->id],
            $hunterFieldTarget->id,
        );

        $range = Venue::query()->updateOrCreate(
            ['slug' => 'sandonia-golf-club'],
            [
                'name' => 'Sandonia Golf Club',
                'province' => Province::Gauteng,
                'town' => 'Kameeldrift East',
                'address' => '23 Reier Road, Kameeldrift East',
                'lat' => -25.663721,
                'lng' => 28.332691,
                'geocode_source' => GeocodeSource::Staff,
                'geocoded_at' => now(),
                'max_distance_m' => 42,
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://polk-hft.co.za/',
                'email' => 'info@polk.co.za',
                'description' => 'Sandonia Golf Club in Kameeldrift East hosts the POLK Hunter Field Target course on fun-shoot days. The course is set in natural woodland and uses steel knock-down animal targets at unknown distances up to 42 m, taken from standing, kneeling and prone positions. Visitors are welcome on hosting days to try the sport.',
                'facilities' => [
                    'Hunter Field Target course up to 42 m',
                    'Up to 40 targets per course',
                    'Natural woodland setting',
                ],
                'notes' => 'Address and coordinates from https://polk-hft.co.za/ and the Sandonia Golf Club pin in Google Maps. The range is active only when POLK is hosting.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $range->syncDisciplines(
            [$hunterFieldTarget->id, $fieldTarget->id],
            $hunterFieldTarget->id,
        );
    }
}
