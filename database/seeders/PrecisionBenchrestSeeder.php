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
 * SAPSSF (national), FSBSA (Free State provincial body) and
 * their host club at Excalibur FireArms Range in Welkom. Based
 * on a 20 December 2026 message from Nick Schoonwinkel (FSBSA
 * president), with every stored fact cross-checked against
 * published sources:
 *
 *  - SAPSSF site at https://www.sapssf.com/
 *  - FSBSA and Excalibur directory entries on The 5th Shot forum
 *    (https://the5thshot.co.za/business-directory/296 and /298)
 *  - 2025 SAPSSF Nationals report on novanews.co.za confirming
 *    FSBSA hosted at the Excalibur FireArms range in Welkom
 *  - Google / Gun Community listings for the Excalibur FireArms
 *    Range at Badenhorst Street, Welkom Mines, 9460.
 *
 * Nick asked us to add his email (zs4nsv51@gmail.com) as the
 * FSBSA contact. His name and personal phone are deliberately
 * kept off the register, matching our chairman-privacy rule.
 */
class PrecisionBenchrestSeeder extends Seeder
{
    public function run(): void
    {
        $airgunBenchrest = Discipline::query()->where('slug', 'benchrest-airgun')->firstOrFail();
        $rimfireBenchrest = Discipline::query()->where('slug', 'rimfire-benchrest')->firstOrFail();

        $sapssf = Organisation::query()->updateOrCreate(
            ['slug' => 'sapssf'],
            [
                'name' => 'South African Precision Sport Shooting Federation',
                'short_name' => 'SAPSSF',
                'type' => OrganisationType::Federation,
                'province' => null,
                'town' => null,
                'website_url' => 'https://www.sapssf.com/',
                'description' => 'National federation for precision sport shooting in South Africa. SAPS-accredited and a registered NPC, affiliated to the South African Shooting Sport Confederation (SASSCo). Runs Air Rifle Benchrest (Light Varmint at 12 ft-lb and Heavy Varmint at 20 ft-lb, both at 25 m), Rimfire Benchrest at 50 m (International Sporter, Light Varmint and Heavy Varmint) and all Extreme Benchrest classes. Shot to the World Rimfire and Air Benchrest Federation (WRABF) rules. Active provinces are Gauteng North, South Gauteng, Free State, Boland, Western Province and Eastern Cape. A national team is selected every second year for the World Cup or World Championship.',
                'accredited' => true,
                'visitors_welcome' => null,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $sapssf->syncDisciplines(
            [$airgunBenchrest->id, $rimfireBenchrest->id],
            $airgunBenchrest->id,
        );

        $fsbsa = Organisation::query()->updateOrCreate(
            ['slug' => 'fsbsa'],
            [
                'name' => 'Free State Benchrest Shooting Association',
                'short_name' => 'FSBSA',
                'type' => OrganisationType::ProvincialBody,
                'province' => Province::FreeState,
                'town' => 'Welkom',
                'email' => 'zs4nsv51@gmail.com',
                'website_url' => 'https://www.sapssf.com/',
                'description' => 'Provincial governing body for benchrest shooting in the Free State, affiliated to the South African Precision Sport Shooting Federation (SAPSSF). Covers Air Rifle Benchrest (including Extreme Benchrest) and Rimfire Benchrest, to WRABF rules. Hosts the SAPSSF National Benchrest Championship at the Excalibur FireArms Range in Welkom, most recently October 2025.',
                'accredited' => true,
                'visitors_welcome' => null,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $fsbsa->syncDisciplines(
            [$airgunBenchrest->id, $rimfireBenchrest->id],
            $airgunBenchrest->id,
        );

        $excalibur = Organisation::query()->updateOrCreate(
            ['slug' => 'excalibur-shooting-club'],
            [
                'name' => 'Excalibur Shooting Club',
                'short_name' => 'Excalibur',
                'type' => OrganisationType::Club,
                'province' => Province::FreeState,
                'town' => 'Welkom',
                'address' => 'Badenhorst Street, Welkom Mines',
                'phone' => '081 247 6214',
                'website_url' => 'https://www.sapssf.com/',
                'description' => 'Benchrest club based at the Excalibur FireArms Range on Badenhorst Street in Welkom Mines. Affiliated to the Free State Benchrest Shooting Association (FSBSA) and the South African Precision Sport Shooting Federation (SAPSSF). Covers Air Rifle Benchrest at 25 m and Rimfire Benchrest at 50 m, to WRABF rules. The club hosts the SAPSSF National Benchrest Championship — most recently 6–8 October 2025.',
                'accredited' => false,
                'visitors_welcome' => null,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $excalibur->syncDisciplines(
            [$airgunBenchrest->id, $rimfireBenchrest->id],
            $airgunBenchrest->id,
        );

        $range = Venue::query()->updateOrCreate(
            ['slug' => 'excalibur-firearms-range'],
            [
                'name' => 'Excalibur FireArms Range',
                'province' => Province::FreeState,
                'town' => 'Welkom',
                'address' => 'Badenhorst Street, Welkom Mines, 9460',
                'lat' => -28.013700,
                'lng' => 26.748119,
                'geocode_source' => GeocodeSource::Staff,
                'geocoded_at' => now(),
                'max_distance_m' => 50,
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://www.sapssf.com/',
                'description' => 'Benchrest range in Welkom Mines and the home venue of the SAPSSF National Benchrest Championship. Built out to World Rimfire and Air Benchrest Federation (WRABF) specifications, with 25 m Air Rifle Benchrest and 50 m Rimfire Benchrest lines. Open Thursdays and Saturdays from 09:00 to 17:00; turning targets available on request.',
                'facilities' => [
                    '25 m Air Rifle Benchrest line',
                    '50 m Rimfire Benchrest line',
                    'Turning targets on request',
                    'Covered benches',
                ],
                'notes' => 'Opening hours as published on the EFR listing: Thursday and Saturday 09:00–17:00. Range contact (081 247 6214) is stored on the Excalibur Shooting Club record.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
        $range->syncDisciplines(
            [$airgunBenchrest->id, $rimfireBenchrest->id],
            $airgunBenchrest->id,
        );
    }
}
