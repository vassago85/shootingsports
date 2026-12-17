<?php

use App\Enums\GeocodeSource;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Models\Provider;
use App\Models\Venue;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Published reserve pin (camp and gate), shared by the camping
     * directories. The bays sit on the same 4,000 ha reserve.
     */
    private const LAT = -33.53445;

    private const LNG = 20.11852;

    public function up(): void
    {
        Venue::query()->updateOrCreate(
            ['slug' => 'gecko-rock-range'],
            [
                'name' => 'Gecko Rock Range',
                'province' => Province::WesternCape,
                'town' => 'Touwsrivier',
                'address' => 'Nougaspoort Valley, Touwsrivier, 6880',
                'lat' => self::LAT,
                'lng' => self::LNG,
                'geocode_source' => GeocodeSource::Staff,
                'geocoded_at' => now(),
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://geckorock.co.za/activities/shooting/',
                'email' => 'jonathan@zeropointsdownacademy.com',
                'description' => <<<'TEXT'
Accredited shooting range on Gecko Rock Private Nature Reserve, about 25 km from Touwsrivier in the Karoo.

The range has handgun, rifle and shotgun bays, a classroom for theory and assessments, and long-range ridges used for precision rifle. Zero Points Down Academy runs PFTC and SAPS accredited firearm training here.

Access is by appointment. Call Sharon Deal on 082 493 8733, or Jonathan Deal on 076 838 5150. Accommodation and catering on the reserve are booked through the Gecko Rock website.
TEXT,
                'facilities' => [
                    'Handgun, rifle and shotgun bays',
                    'Classroom for theory and assessments',
                    'Long-range ridges for precision rifle',
                    'Accommodation and catering on the reserve',
                    'Access by appointment',
                ],
                'notes' => 'Sharon Deal 082 493 8733. Jonathan Deal 076 838 5150. Travis Deal 082 821 3688. Reception 023 358 9902. jonathan@zeropointsdownacademy.com. https://geckorock.co.za. Training: https://www.zeropointsdownacademy.com/',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
            ],
        );

        Provider::query()->updateOrCreate(
            ['slug' => 'zero-points-down-academy'],
            [
                'name' => 'Zero Points Down Academy',
                'category' => ProviderCategory::Instructor,
                'province' => Province::WesternCape,
                'town' => 'Touwsrivier',
                'lat' => self::LAT,
                'lng' => self::LNG,
                'email' => 'jonathan@zeropointsdownacademy.com',
                'phone' => '076 838 5150',
                'website_url' => 'https://www.zeropointsdownacademy.com/#book',
                'tagline' => 'PFTC and SAPS accredited firearm training at Gecko Rock, Touwsrivier.',
                'description' => <<<'TEXT'
Zero Points Down Academy trains shooters at Gecko Rock Range, on Gecko Rock Private Nature Reserve outside Touwsrivier. Courses cover handgun, bolt-action rifle, semi-automatic rifle and shotgun, from first competency to instructor level, with classroom theory and live fire.

Basic training starts at R3,250 for one platform plus Knowledge of the Firearms Control Act. Further platforms and business-purpose unit standards are priced on the academy website.

Book on the academy website, or WhatsApp Jonathan Deal on 076 838 5150. Landline 023 358 9902.
TEXT,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
            ],
        );
    }

    public function down(): void
    {
        Venue::query()->where('slug', 'gecko-rock-range')->forceDelete();
        Provider::query()->where('slug', 'zero-points-down-academy')->forceDelete();
    }
};
