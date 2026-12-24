<?php

namespace App\Actions;

use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Create one or more private drafts that copy the reusable detail of
 * an existing event. The original is untouched.
 *
 * Two entry points:
 *
 *   {@see self::__invoke}  — one draft with no `starts_at`. The
 *       organiser picks the date on the Edit screen before submitting.
 *       Kept so the old "pick a date later" flow still works.
 *
 *   {@see self::forDates} — one draft per date in the supplied list.
 *       Each draft inherits the source's host, range, discipline,
 *       flags, fee structure and extra-venue pivot — only `starts_at`
 *       differs. All drafts are created inside a single DB
 *       transaction, so either every draft lands or none of them do.
 *
 * Authorisation: the acting user must be staff, OR their organisations
 * must include the event's host, OR they must be the person who
 * originally submitted the event (`created_by`). The `created_by`
 * case covers organisers whose match was re-hosted to a different club
 * during staff moderation — without it, their own submission becomes
 * undupe-able the moment the host row changes. Anyone else gets a 403;
 * the action is the single gatekeeper so a UI-only check (Filament
 * visible()) cannot leak the capability.
 *
 * Each draft runs through {@see ApproveSubmittedMatch} the same way a
 * direct submission does, so there is one approval flow for new,
 * duplicated and multi-date drafts.
 */
class DuplicateEvent
{
    /**
     * The hard cap on how many extra dates a single multi-date
     * duplicate request can create. Keeps a slip of the pen from
     * pushing 300 drafts into the staff review queue; the organiser
     * can still submit the overflow in a second batch.
     */
    public const int MAX_DATES = 52;

    public function __invoke(Event $event, User $actor): Event
    {
        if (! $this->authorise($event, $actor)) {
            throw new AuthorizationException('You can only duplicate events your clubs host.');
        }

        return DB::transaction(fn (): Event => $this->buildDraft($event, $actor, null));
    }

    /**
     * Duplicate the event into N drafts, one per date in `$dates`.
     * Each draft inherits the source's host, range, discipline, flags,
     * fee structure and extra-venue pivot — only `starts_at` differs.
     * All drafts are created inside a single transaction, so either
     * every draft lands or none of them do.
     *
     * The caller must pass between 1 and {@see self::MAX_DATES} dates;
     * duplicates in the list are rejected so an organiser does not
     * accidentally land two drafts on the same day.
     *
     * @param  array<int, Carbon|string>  $dates
     * @return Collection<int, Event>
     */
    public function forDates(Event $event, User $actor, array $dates): Collection
    {
        if (! $this->authorise($event, $actor)) {
            throw new AuthorizationException('You can only duplicate events your clubs host.');
        }

        $parsed = $this->parseDates($dates);

        return DB::transaction(function () use ($event, $actor, $parsed): Collection {
            return $parsed->map(fn (Carbon $date): Event => $this->buildDraft($event, $actor, $date));
        });
    }

    /**
     * Clone the reusable detail of the source event into a new draft
     * row. Pass `$startsAt` null for the "pick a date later" flow
     * (the original behaviour); pass a date for the multi-date flow.
     */
    private function buildDraft(Event $event, User $actor, ?Carbon $startsAt): Event
    {
        $event->loadMissing('hostOrganisation');

        $except = [
            // These never come along: they are per-run data.
            'slug',
            'confirmed_at',
            'original_starts_at',
            'last_material_change_at',
            'match_alerts_sent_at',
            'platform_fee_paid_at',
            'platform_fee_reference',
            'platform_fee_amount_cents',
            'deadcenter_support_paid_at',
            'deadcenter_support_reference',
            'deadcenter_support_amount_cents',
            'last_verified_at',
            'needs_review',
            'import_notes',
            'entries_taken',
            'deleted_at',
            // Postgres-generated column (see
            // database/migrations/2026_09_09_100014_add_search_indexes.php):
            // `tsvector GENERATED ALWAYS AS (…) STORED`. Postgres
            // rejects an explicit value — "SQLSTATE[428C9]: cannot
            // insert a non-DEFAULT value into column search_vector"
            // — so it must be stripped before the draft insert so
            // the column repopulates itself on write. Any other
            // GENERATED column added to events in future belongs on
            // this list for the same reason.
            'search_vector',
        ];

        // On-site entry toggles follow the platform-fee flag: the fee
        // is paid per event, so on a host that relies on the once-off
        // fee (not the Club subscription) the draft must start with
        // the toggles off. Without this,
        // {@see \App\Observers\EventObserver::saving} throws
        // "On-site entries are part of the club subscription …" on
        // the first save of the duplicate, which is the "I get an
        // error message when duplicating" bug organisers hit in
        // production. A host whose Club subscription already unlocks
        // on-site entries keeps the toggles so club duplicates still
        // carry Paystack, platform entries and team entries forward.
        if (! (bool) $event->hostOrganisation?->allowsClubFeature('on_site_entries')) {
            $except[] = 'entry_collection';
            $except[] = 'accepts_platform_entries';
            $except[] = 'accepts_team_entries';
        }

        $draft = $event->replicate($except);

        $draft->fill([
            'slug' => $this->uniqueSlug($event->title, $startsAt),
            'starts_at' => $startsAt,
            'ends_at' => null,
            'status' => EventStatus::Draft,
            'publication' => EventPublication::Draft,
            'source' => ListingSource::Submission,
            'created_by' => $actor->id,
        ]);

        $draft->save();

        // Disciplines, flags and extra venues are pivot data — the
        // replicate() above only copies column values. Re-sync them
        // explicitly so the draft inherits the taxonomy of the source
        // event without back-editing the original.
        $disciplineIds = $event->disciplines()->pluck('disciplines.id')->all();

        if ($disciplineIds !== []) {
            $draft->disciplines()->sync($disciplineIds);
        }

        $flagIds = $event->flags()->pluck('flags.id')->all();

        if ($flagIds !== []) {
            $draft->flags()->sync($flagIds);
        }

        $venueRows = $event->venues()
            ->get()
            ->map(fn ($venue): array => [
                'venue_id' => $venue->id,
                'day_label' => $venue->pivot->day_label,
                'starts_on' => $venue->pivot->starts_on,
            ])
            ->all();

        if ($venueRows !== []) {
            $draft->syncVenues($venueRows);
        }

        return $draft->fresh(['hostOrganisation', 'venue', 'disciplines', 'flags']) ?? $draft;
    }

    /**
     * Normalise the caller's date list into ordered Carbon dates.
     * Rejects an empty list, over-cap lists, and duplicate dates so
     * the organiser gets one clear error rather than a half-saved
     * batch.
     *
     * @param  array<int, Carbon|string>  $dates
     * @return Collection<int, Carbon>
     */
    private function parseDates(array $dates): Collection
    {
        if ($dates === []) {
            throw new InvalidArgumentException('Pick at least one date for the duplicate.');
        }

        if (count($dates) > self::MAX_DATES) {
            throw new InvalidArgumentException('You can duplicate to up to '.self::MAX_DATES.' dates at a time. Submit the rest in a second batch.');
        }

        $parsed = collect($dates)->map(fn (Carbon|string $date): Carbon => $date instanceof Carbon
            ? $date->copy()->startOfDay()
            : Carbon::parse($date)->startOfDay());

        $keys = $parsed->map(fn (Carbon $date): string => $date->toDateString());

        if ($keys->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Each date must be unique. Remove the duplicate entries and try again.');
        }

        return $parsed->sort()->values();
    }

    private function authorise(Event $event, User $actor): bool
    {
        if ($actor->is_staff) {
            return true;
        }

        if ($event->created_by !== null && $event->created_by === $actor->id) {
            return true;
        }

        if ($event->host_organisation_id === null) {
            return false;
        }

        return $actor->organisations()
            ->whereKey($event->host_organisation_id)
            ->exists();
    }

    /**
     * Build a readable, unique slug for the draft. The dated variant
     * (`spring-steel-2027-03-14`) is used when the caller passes a
     * concrete date; otherwise the historical `-copy` suffix stays,
     * matching the original "pick a date later" flow.
     */
    private function uniqueSlug(?string $title, ?Carbon $startsAt = null): string
    {
        $base = Str::slug((string) ($title ?? 'event'));
        $seed = $startsAt !== null
            ? $base.'-'.$startsAt->format('Y-m-d')
            : $base.'-copy';

        $slug = $seed;
        $suffix = 2;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = $seed.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
