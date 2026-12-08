<?php

namespace App\Imports;

use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\Province;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Reads the SAPRF partner feed (saprf-platform, MatchController::apiEventsFeed).
 *
 * The feed lists every upcoming published match, cancelled ones included,
 * so nothing is scraped from the public events pages.
 */
class SaprfCalendarImporter
{
    private const FEED_URL = 'https://saprf.co.za/api/v1/events/feed';

    public function __construct(private CalendarImporter $importer) {}

    /**
     * @return array{created: int, updated: int, skipped: int}
     */
    public function import(): array
    {
        $token = (string) config('services.saprf.feed_token');

        if ($token === '') {
            throw new RuntimeException('SAPRF_FEED_TOKEN is not set. The SAPRF feed is behind a shared bearer token; without it every request gets a 401.');
        }

        $payload = Http::timeout(20)
            ->withUserAgent('ShootingSportsBot/1.0 (+https://shootingsports.co.za)')
            ->withToken($token)
            ->acceptJson()
            ->get(self::FEED_URL)
            ->throw()
            ->json();

        if (! is_array($payload) || ! is_array($payload['data'] ?? null)) {
            throw new RuntimeException('The SAPRF feed did not return a list of matches.');
        }

        $host = $this->importer->federation(
            'saprf',
            'South African Precision Rifle Federation',
            'https://saprf.co.za',
        );

        return $this->importer->persist($host, $this->parse($payload));
    }

    /**
     * @param  array{data?: list<mixed>}  $payload
     * @return list<ImportedMatch>
     */
    public function parse(array $payload): array
    {
        $matches = [];

        foreach ($payload['data'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $parsed = $this->match($row);

            if ($parsed) {
                $matches[] = $parsed;
            }
        }

        return $matches;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function match(array $row): ?ImportedMatch
    {
        $id = $row['id'] ?? null;
        $title = $this->text($row['name'] ?? null);
        $url = $this->text($row['url'] ?? null);
        $startsAt = $this->date($row['starts_on'] ?? null);

        if (! is_numeric($id) || $title === null || $url === null || ! $startsAt) {
            return null;
        }

        $endsAt = $this->date($row['ends_on'] ?? null);

        if ($endsAt && $endsAt->lte($startsAt)) {
            $endsAt = null;
        }

        $notes = [];
        $level = $this->level($row['level'] ?? null);

        if ($level === null) {
            $level = EventLevel::Club;
            $notes[] = 'SAPRF level "'.($this->text($row['level'] ?? null) ?? 'none').'" is not one this calendar knows. Listed as Club until staff confirm.';
        }

        $venueName = $this->text($row['venue_name'] ?? null);
        $town = $this->text($row['town'] ?? null);
        $provinceLabel = $this->text($row['province'] ?? null);

        // SAPRF often publishes a match with a town before the range is
        // booked. A town is not a range, so the match stays unlinked
        // rather than adding the town to the range directory.
        if ($venueName === null && $town !== null) {
            $notes[] = 'SAPRF names a town but no range yet: '
                .implode(', ', array_filter([$town, $provinceLabel]))
                .'. Match left unlinked.';
        }

        return new ImportedMatch(
            externalId: 'saprf-event-'.$id,
            title: $title,
            entryUrl: $url,
            startsAt: $startsAt,
            endsAt: $endsAt,
            level: $level,
            status: $this->status($row),
            province: Province::resolve($this->text($row['province_code'] ?? null)) ?? Province::resolve($provinceLabel),
            venueName: $venueName,
            disciplineSlug: $this->discipline($row['discipline'] ?? null),
            venueTown: $town,
            needsReview: $notes !== [],
            importNotes: $notes === [] ? null : implode("\n", $notes),
        );
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function date(mixed $value): ?Carbon
    {
        $value = $this->text($value);

        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value, 'Africa/Johannesburg')->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * SAPRF's "final" is the SA Championships: national in reach, so it is
     * listed as National. Both club levels are club matches here.
     */
    private function level(mixed $value): ?EventLevel
    {
        return match (strtolower((string) $this->text($value))) {
            'club_only', 'club_provincial' => EventLevel::Club,
            'provincial' => EventLevel::Provincial,
            'national', 'final' => EventLevel::National,
            'international' => EventLevel::International,
            default => null,
        };
    }

    /**
     * Entries only count as open when SAPRF's own entry state says so.
     * Not open yet, closed and still being set up all mean the date
     * stands but nobody can enter today.
     *
     * @param  array<string, mixed>  $row
     */
    private function status(array $row): EventStatus
    {
        $match = strtolower((string) $this->text($row['status'] ?? null));
        $entries = strtolower((string) $this->text($row['registration_status'] ?? null));

        return match (true) {
            $match === 'cancelled', $entries === 'cancelled' => EventStatus::Cancelled,
            $entries === 'open' => EventStatus::EntriesOpen,
            $entries === 'full', $entries === 'waitlist' => EventStatus::Full,
            default => EventStatus::Confirmed,
        };
    }

    private function discipline(mixed $value): string
    {
        return match (strtoupper((string) $this->text($value))) {
            'PR22' => 'pr22-rimfire',
            'PRS' => 'prs',
            default => 'precision-rifle',
        };
    }
}
