<?php

namespace Database\Seeders;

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
 * Richards Bay Sport Shooting Club (RBSSC), from
 * https://rbssc.co.za/ on 20 December 2026. The club website
 * does not publish a street address, phone or map pin, so the
 * range is stored with the published postal town only and no
 * coordinates. Upcoming matches on the home page are 2026
 * KZNPSA league dates that have passed, and the 2027 league
 * calendar has not yet been published, so no events are seeded.
 */
class RichardsBaySportShootingClubSeeder extends Seeder
{
    public function run(): void
    {
        $ipsc = Discipline::query()->where('slug', 'ipsc-practical')->firstOrFail();
        $ipscRifle = Discipline::query()->where('slug', 'ipsc-rifle')->firstOrFail();
        $pcc = Discipline::query()->where('slug', 'pcc')->firstOrFail();

        $club = Organisation::query()->updateOrCreate(
            ['slug' => 'richards-bay-sport-shooting-club'],
            [
                'name' => 'Richards Bay Sport Shooting Club',
                'short_name' => 'RBSSC',
                'type' => OrganisationType::Club,
                'province' => Province::KwaZuluNatal,
                'town' => 'Richards Bay',
                'email' => 'rbsportshootingclub@gmail.com',
                'website_url' => 'https://rbssc.co.za/',
                'description' => 'Richards Bay Sport Shooting Club serves firearm owners in the Richards Bay, Empangeni and surrounding areas, and is one of the largest shooting clubs in KwaZulu-Natal. More than 270 members shoot handgun, shotgun, rifle and Pistol Calibre Carbine (PCC). The club runs to IPSC rules and is affiliated to the KwaZulu-Natal Practical Shooting Association (KZNPSA), the South African Practical Shooting Association (SAPSA) and the International Practical Shooting Confederation (IPSC). The range is open to members 7 days a week, with organised shoots every Saturday from 14:00 to 17:00. New members complete an application with the club and a mandatory induction on the range rules. The postal address is PO Box 754, Richards Bay 3900.',
                'accredited' => false,
                'visitors_welcome' => true,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $club->syncDisciplines(
            [$ipsc->id, $ipscRifle->id, $pcc->id],
            $ipsc->id,
        );

        $range = Venue::query()->updateOrCreate(
            ['slug' => 'richards-bay-sport-shooting-club-range'],
            [
                'name' => 'Richards Bay Sport Shooting Club Range',
                'province' => Province::KwaZuluNatal,
                'town' => 'Richards Bay',
                'max_distance_m' => 100,
                'bay_count' => 10,
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://rbssc.co.za/',
                'email' => 'rbsportshootingclub@gmail.com',
                'description' => 'Club range for Richards Bay Sport Shooting Club with 10 bays, including two 100 m rifle ranges, a 50 m shotgun range and a tyre house. Secure parking, braai and ablution facilities on site. Open to members 7 days a week; organised shoots every Saturday 14:00–17:00.',
                'facilities' => [
                    'Two 100 m rifle ranges',
                    '50 m shotgun range',
                    'Tyre house',
                    'Secure parking',
                    'Braai facilities',
                    'Ablution facilities',
                ],
                'notes' => 'Address and coordinates are not published on https://rbssc.co.za/, so the range is stored without a street address or map pin.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $range->syncDisciplines(
            [$ipsc->id, $ipscRifle->id, $pcc->id],
            $ipsc->id,
        );
    }
}
