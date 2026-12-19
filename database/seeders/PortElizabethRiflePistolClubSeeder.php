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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Port Elizabeth Rifle and Pistol Club, from https://perpc.co.za/
 * on 19 December 2026. Membership fees are from /membership/.
 * Upcoming matches are from the public events list. The Google
 * Maps short link on the contact page does not resolve to the
 * club, so the range is stored without coordinates.
 */
class PortElizabethRiflePistolClubSeeder extends Seeder
{
    public function run(): void
    {
        $disciplines = $this->disciplines();
        $primary = $disciplines->get('ipsc-practical');

        if ($primary === null) {
            throw new RuntimeException('IPSC Practical discipline is missing.');
        }

        $club = $this->club();
        $range = $this->range();
        $ids = $disciplines->pluck('id')->all();

        $club->syncDisciplines($ids, $primary->id);
        $range->syncDisciplines($ids, $primary->id);

        foreach ($this->events() as $row) {
            $atClub = $row['venue'] === 'perpc';
            $event = Event::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'host_organisation_id' => $club->id,
                    'venue_id' => $atClub ? $range->id : null,
                    'starts_at' => $row['starts_at'],
                    'ends_at' => $row['ends_at'],
                    'all_day' => $row['all_day'],
                    'level' => $row['level'],
                    'kind' => EventKind::Competition,
                    'status' => EventStatus::Confirmed,
                    'publication' => EventPublication::Published,
                    'confirmed_at' => now(),
                    'website_url' => $row['url'],
                    'description' => $row['description'],
                    'import_notes' => 'Public calendar on https://perpc.co.za/events/.',
                    'source' => ListingSource::Staff,
                    'last_verified_at' => now(),
                ],
            );

            $eventDisciplines = [];

            foreach ($row['disciplines'] as $slug) {
                $discipline = $disciplines->get($slug);

                if ($discipline !== null) {
                    $eventDisciplines[] = $discipline->id;
                }
            }

            if ($eventDisciplines !== []) {
                $event->syncDisciplines($eventDisciplines, $eventDisciplines[0]);
            }
        }
    }

    private function club(): Organisation
    {
        return Organisation::query()->updateOrCreate(
            ['slug' => 'port-elizabeth-rifle-and-pistol-club'],
            [
                'name' => 'Port Elizabeth Rifle and Pistol Club',
                'short_name' => 'PERPC',
                'type' => OrganisationType::Club,
                'province' => Province::EasternCape,
                'town' => 'Port Elizabeth',
                'address' => 'Blomme Lane, Greenbushes',
                'email' => 'info@perpc.co.za',
                'phone' => '041 585 0157',
                'website_url' => 'https://perpc.co.za/',
                'description' => 'Port Elizabeth Rifle and Pistol Club (PERPC) at Blomme Lane, Greenbushes. The club dates to the late 1800s and runs IPSC handgun, shotgun and rifle, plus Big Bore, Black Powder, Steel Challenge and Cowboy Action, on NRCS approved ranges. IPSC competitions take place on the 2nd and 4th weekend of every month from 1pm. Guests are welcome when accompanied by a member. New members must attend a Safety Orientation Workshop. Membership is applied for on perpc.co.za. For 1 April 2026 to 31 March 2027, new membership is R1,150 (R950 plus a R200 joining fee), annual renewal is R950, an additional family member is R475, SAPSA membership is R1,400, and Family or Scholar SAPSA membership for members under 18 is R550. Corporate range use is on request. Membership expires on 31 March.',
                'logo_path' => $this->storeLogo(),
                'accredited' => false,
                'visitors_welcome' => true,
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
    }

    private function range(): Venue
    {
        return Venue::query()->updateOrCreate(
            ['slug' => 'port-elizabeth-rifle-and-pistol-club-range'],
            [
                'name' => 'Port Elizabeth Rifle and Pistol Club Range',
                'province' => Province::EasternCape,
                'town' => 'Port Elizabeth',
                'address' => 'Blomme Lane, Greenbushes',
                'max_distance_m' => 200,
                'access' => VenueAccess::GuestByArrangement,
                'website_url' => 'https://perpc.co.za/',
                'email' => 'info@perpc.co.za',
                'description' => 'Club range at Blomme Lane, Greenbushes, Port Elizabeth. A 200 m rifle range, 15 shorter ranges from 5 m to 50 m, and a members\' clubhouse. Guests must be accompanied by a member.',
                'facilities' => [
                    '200 m rifle range',
                    '15 shorter ranges from 5 m to 50 m',
                    'Members\' clubhouse',
                ],
                'notes' => 'Address and facilities from https://perpc.co.za/ and https://perpc.co.za/contact/. The contact-page Maps short link does not resolve to this range, so coordinates are left empty.',
                'status' => ListingStatus::Published,
                'verification_state' => VerificationState::Unconfirmed,
                'source' => ListingSource::Staff,
                'last_verified_at' => now(),
            ],
        );
    }

    /**
     * @return Collection<string, Discipline>
     */
    private function disciplines(): Collection
    {
        $slugs = [
            'ipsc-practical',
            'steel-challenge',
        ];

        $disciplines = Discipline::query()->whereIn('slug', $slugs)->get()->keyBy('slug');

        foreach ($slugs as $slug) {
            if (! $disciplines->has($slug)) {
                throw new RuntimeException('Missing discipline ['.$slug.'].');
            }
        }

        return $disciplines;
    }

    /**
     * Upcoming matches published on the club calendar from 19 December 2026.
     * Events whose titles name another range keep that name in the
     * description and are not pinned to the Greenbushes range.
     *
     * @return list<array{slug: string, title: string, starts_at: string, ends_at: string|null, all_day: bool, level: EventLevel, venue: string, url: string, description: string, disciplines: list<string>}>
     */
    private function events(): array
    {
        return [
            $this->event(
                'perpc-club-shoot-handgun-pcc-2027-01-16',
                'Club shoot – Handgun & PCC – PERPC',
                '2027-01-16 00:00:00',
                null,
                true,
                EventLevel::Club,
                'perpc',
                'https://perpc.co.za/event/club-shoot-handgun-pcc-perpc/',
                'Club shoot for handgun and PCC at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 16 January 2027.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-falcon-2027-01-16',
                'Handgun & PCC League II FALCON NEW VENUE',
                '2027-01-16 00:00:00',
                null,
                true,
                EventLevel::Series,
                'away',
                'https://perpc.co.za/event/handgun-pcc-league/',
                'Handgun and PCC League II listed by PERPC for 16 January 2027 at Falcon, marked on the club calendar as a new venue.',
            ),
            $this->event(
                'perpc-handgun-champs-round-1-excalibur-2027-01-29',
                '1st Round Handgun Champs III Excalibur',
                '2027-01-29 00:00:00',
                '2027-01-31 00:00:00',
                true,
                EventLevel::Series,
                'away',
                'https://perpc.co.za/event/1st-round-handgun-champsiiiexcalibur/',
                '1st Round Handgun Champs III listed by PERPC for 29 to 31 January 2027 at Excalibur.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-2027-02-13',
                'Handgun & PCC League II PERPC',
                '2027-02-13 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/handgun-pcc-leagueiiperpc/',
                'Handgun and PCC League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 13 February 2027.',
            ),
            $this->event(
                'perpc-shotgun-league-2027-03-06',
                'PERPC Shotgun League II',
                '2027-03-06 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/perpcshotgun-leagueiiperpc/',
                'PERPC Shotgun League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 6 March 2027.',
                [],
            ),
            $this->event(
                'perpc-handgun-pcc-league-2027-03-20',
                'PERPC Handgun & PCC League II',
                '2027-03-20 08:00:00',
                '2027-03-20 17:00:00',
                false,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/perpchandgun-pcc-leagueiiperpc/',
                'PERPC Handgun and PCC League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 20 March 2027, 08:00–17:00.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-2027-04-10',
                'Handgun & PCC League II PERPC',
                '2027-04-10 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/handgun-pcc-leagueiiperpc-2/',
                'Handgun and PCC League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 10 April 2027.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-2027-05-08',
                'Handgun & PCC League II PERPC',
                '2027-05-08 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/handgun-pcc-leagueiiperpc-3/',
                'Handgun and PCC League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 8 May 2027.',
            ),
            $this->event(
                'perpc-sa-handgun-champs-round-2-magnum-2027-06-05',
                '2nd Round S.A. Champs Handgun III Magnum Range',
                '2027-06-05 00:00:00',
                '2027-06-06 00:00:00',
                true,
                EventLevel::National,
                'away',
                'https://perpc.co.za/event/2nd-round-s-a-champs-handguniiimagnum-range/',
                '2nd Round S.A. Champs Handgun III listed by PERPC for 5 to 6 June 2027 at Magnum Range.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-falcon-2027-06-12',
                'Handgun & PCC League II FALCON',
                '2027-06-12 00:00:00',
                null,
                true,
                EventLevel::Series,
                'away',
                'https://perpc.co.za/event/handgun-pcc-leagueiifalcon/',
                'Handgun and PCC League II listed by PERPC for 12 June 2027 at Falcon.',
            ),
            $this->event(
                'perpc-handgun-pcc-league-2027-08-17',
                'PERPC Handgun & PCC League II',
                '2027-08-17 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/perpchandgun-pcc-leagueiiperpc-2/',
                'PERPC Handgun and PCC League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 17 August 2027.',
            ),
            $this->event(
                'perpc-shotgun-league-2027-09-04',
                'PERPC Shotgun League II',
                '2027-09-04 00:00:00',
                null,
                true,
                EventLevel::Series,
                'perpc',
                'https://perpc.co.za/event/perpcshotgun-leagueiiperpc-2/',
                'PERPC Shotgun League II at Port Elizabeth Rifle and Pistol Club, Blomme Lane, Greenbushes, on 4 September 2027.',
                [],
            ),
        ];
    }

    /**
     * @param  list<string>  $disciplines
     * @return array{slug: string, title: string, starts_at: string, ends_at: string|null, all_day: bool, level: EventLevel, venue: string, url: string, description: string, disciplines: list<string>}
     */
    private function event(
        string $slug,
        string $title,
        string $startsAt,
        ?string $endsAt,
        bool $allDay,
        EventLevel $level,
        string $venue,
        string $url,
        string $description,
        array $disciplines = ['ipsc-practical'],
    ): array {
        return [
            'slug' => $slug,
            'title' => $title,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'all_day' => $allDay,
            'level' => $level,
            'venue' => $venue,
            'url' => $url,
            'description' => $description,
            'disciplines' => $disciplines,
        ];
    }

    private function storeLogo(): ?string
    {
        $source = database_path('seeders/data/perpc-logo.png');

        if (! is_file($source)) {
            return Organisation::query()->where('slug', 'port-elizabeth-rifle-and-pistol-club')->value('logo_path');
        }

        $path = 'organisation-logos/perpc.png';
        Storage::disk('media')->put($path, (string) file_get_contents($source));

        return $path;
    }
}
