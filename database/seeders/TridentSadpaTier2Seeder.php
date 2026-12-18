<?php

namespace Database\Seeders;

use App\Enums\EventKind;
use App\Enums\EventLevel;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Enums\VenueAccess;
use App\Enums\VerificationState;
use App\Models\Discipline;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * SADPA Tier 2 multi-platform match hosted by Trident Sport Shooting
 * Club at Rooikraal on Saturday 23 January 2027. Facts are taken from
 * the club poster. Idempotent.
 */
class TridentSadpaTier2Seeder extends Seeder
{
    private const SLUG = 'trident-sadpa-tier-2-2027-01-23';

    public function run(): void
    {
        $discipline = Discipline::query()->where('slug', 'multigun')->first();

        if ($discipline === null) {
            return;
        }

        $host = Organisation::query()->firstOrCreate(
            ['slug' => 'trident-sport-shooting-club'],
            [
                'name' => 'Trident Sport Shooting Club',
                'short_name' => 'Trident',
                'type' => OrganisationType::Club,
                'description' => 'Sport shooting club established in 2025. Skill, discipline, community.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
            ],
        );

        $host->syncDisciplines([$discipline->id], $discipline->id);

        $venue = Venue::query()->firstOrCreate(
            ['slug' => 'rooikraal-shooting-range'],
            [
                'name' => 'Rooikraal Shooting Range',
                'province' => Province::Gauteng,
                'town' => 'Heidelberg',
                'access' => VenueAccess::GuestByArrangement,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
            ],
        );

        $event = Event::query()->updateOrCreate(
            ['slug' => self::SLUG],
            [
                'title' => 'SADPA Tier 2 Multi-Platform Match',
                'host_organisation_id' => $host->id,
                'venue_id' => $venue->id,
                'starts_at' => '2027-01-23 07:30:00',
                'ends_at' => null,
                'all_day' => false,
                'level' => EventLevel::Club,
                'kind' => EventKind::Competition,
                'status' => EventStatus::EntriesOpen,
                'publication' => EventPublication::Published,
                'confirmed_at' => now(),
                'entry_fee_cents' => 25000,
                'entry_url' => 'https://practiscore.com/tssk-sadpa-tier-2-multi-platform-match-23-january-2027/register',
                'description' => <<<'TEXT'
Saturday 23 January 2027 at Rooikraal Shooting Range, Heidelberg. SADPA Tier 2 multi-platform match (rifle, shotgun and handgun), hosted by Trident Sport Shooting Club.

Registration and equipment check from 06:30. The match starts at 07:30. Entry is R250. A braai pack is R200; arrange one if you are staying for lunch.

Read the SADPA Rulebook 2.6 when you register. Arrive early for registration and the equipment check, and bring enough ammunition for your round count.
TEXT,
                'banner_path' => $this->storeBanner(),
                'import_notes' => 'Club poster. PractiScore registration. Braai pack is optional and is not the entry fee. Province set to Gauteng for Rooikraal, Heidelberg.',
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );

        $event->syncDisciplines([$discipline->id], $discipline->id);
    }

    private function storeBanner(): ?string
    {
        $filename = 'trident-sadpa-tier-2-2027-01-23.jpg';
        $source = database_path('seeders/data/'.$filename);

        if (! is_file($source)) {
            return Event::query()->where('slug', self::SLUG)->value('banner_path');
        }

        $path = 'event-banners/'.$filename;
        Storage::disk('media')->put($path, file_get_contents($source));

        return $path;
    }
}
