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
 * Northcliff Country Club Air Rifle, from
 * http://northcliffcountryclub.co.za/airrifle.html on 20 December 2026.
 * Air rifle is one of several sports the country club hosts on the
 * corner of Fir and Pendoring Road, Northcliff. The air rifle section
 * runs a club shoot on the last Sunday of every month and welcomes
 * new shooters of any age or experience level. No published
 * coordinates, so the range is stored without a map pin.
 */
class NorthcliffAirRifleSeeder extends Seeder
{
    public function run(): void
    {
        $tenMetre = Discipline::query()->where('slug', '10m-air-rifle')->firstOrFail();

        $club = Organisation::query()->updateOrCreate(
            ['slug' => 'northcliff-country-club-air-rifle'],
            [
                'name' => 'Northcliff Country Club Air Rifle',
                'short_name' => 'NCC Air Rifle',
                'type' => OrganisationType::Club,
                'province' => Province::Gauteng,
                'town' => 'Johannesburg',
                'address' => 'Corner Fir and Pendoring Road, Northcliff',
                'email' => 'manager@northcliffcountryclub.co.za',
                'phone' => '065 604 9227',
                'website_url' => 'http://northcliffcountryclub.co.za/airrifle.html',
                'description' => 'Air rifle section of Northcliff Country Club, a non-profit community club on the corner of Fir and Pendoring Road, Northcliff, Johannesburg. The section runs a club shoot on the last Sunday of every month and welcomes air rifle enthusiasts of any age, experience or equipment. New shooters are introduced to safe gun handling.',
                'accredited' => false,
                'visitors_welcome' => true,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $club->syncDisciplines([$tenMetre->id], $tenMetre->id);

        $range = Venue::query()->updateOrCreate(
            ['slug' => 'northcliff-country-club'],
            [
                'name' => 'Northcliff Country Club',
                'province' => Province::Gauteng,
                'town' => 'Johannesburg',
                'address' => 'Corner Fir and Pendoring Road, Northcliff',
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'http://northcliffcountryclub.co.za/',
                'email' => 'manager@northcliffcountryclub.co.za',
                'description' => 'Northcliff Country Club is a non-profit community club on the corner of Fir and Pendoring Road, Northcliff, Johannesburg, founded in 1957. The air rifle section runs its club shoot on the last Sunday of every month.',
                'facilities' => [
                    'Last-Sunday-of-the-month club air rifle shoot',
                    'Country-club grounds with on-site parking',
                ],
                'notes' => 'Published facts from http://northcliffcountryclub.co.za/ and /airrifle.html. No map pin is published for the air rifle shoot, so coordinates are left empty.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $range->syncDisciplines([$tenMetre->id], $tenMetre->id);
    }
}
