<?php

use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Models\Venue;
use App\Models\VenueAlias;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $venue = Venue::query()->updateOrCreate(
            ['slug' => 'blesbok-shooting-range'],
            [
                'name' => 'Blesbok Shooting Range',
                'province' => Province::Gauteng,
                'town' => 'Springs',
                'address' => 'Plover Street, Struisbult, Springs',
                'max_distance_m' => 300,
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://www.blesbokshooting.co.za/',
                'description' => <<<'TEXT'
Blesbok Shooting Range, also known as Zincor Shooting Range, is a non-profit range at Struisbult, Springs. It sits on the former Zincor (now EBM) grounds, off Plover Street, near Blesbokspruit and the Marievale Bird Sanctuary.

Rifle shooters use shaded benches from 50 m to 200 m, for about 14 shooters and any calibre, plus a 300 m grass pad for about 10 shooters. Handgun is typically two sessions a month, covering casual training and practical pistol. Shotgun and bow are on the same grounds.

The range hosts South African Service Rifle Association (SASRA) Gauteng league shoots. It holds SABS certification AZC2004/203, SAPS accreditation 3000382 and NRCS registration AZC2004/208, and is an NHSA-friendly range.

Bookings, the schedule, membership payments and current rules are on the range website. Danny Mzyk (Vice Chairman, Chief Range Officer and Treasurer) takes bookings on 082 976 6133. Chairman Johan de Jager is on 083 271 0010. Chief Safety Officer Johan Turck is on 071 257 9541. Secretary Willem Schmidt is on 084 209 5458.
TEXT,
                'facilities' => [
                    'Shaded rifle benches from 50 m to 200 m, about 14 shooters, any calibre',
                    '300 m grass rifle pad, about 10 shooters',
                    'Handgun sessions for casual training and practical pistol',
                    'Shotgun and bow',
                ],
                'notes' => 'Danny Mzyk (Vice Chairman / Chief Range Officer / Treasurer) 082 976 6133 — bookings, schedule, membership payments. Johan de Jager (Chairman) 083 271 0010. Johan Turck (Chief Safety Officer) 071 257 9541. Willem Schmidt (Secretary / Admin) 084 209 5458. SABS AZC2004/203. SAPS accreditation 3000382. NRCS AZC2004/208. NHSA-friendly. https://www.blesbokshooting.co.za/ https://www.blesbokshooting.co.za/blesbok_006.htm https://sasra.co.za/events/tag/gauteng/list/ Older community posts about day fees are stale. Confirm the fee and the day-shoot rules with Danny Mzyk before quoting them.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
            ],
        );

        VenueAlias::query()->updateOrCreate(
            ['venue_id' => $venue->id, 'name' => 'Zincor Shooting Range'],
            ['slug' => 'zincor', 'source' => 'staff'],
        );

        VenueAlias::query()->updateOrCreate(
            ['venue_id' => $venue->id, 'name' => 'Zincor'],
            ['source' => 'staff'],
        );
    }

    public function down(): void
    {
        Venue::query()->where('slug', 'blesbok-shooting-range')->forceDelete();
    }
};
