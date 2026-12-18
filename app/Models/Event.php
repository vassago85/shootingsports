<?php

namespace App\Models;

use App\Enums\EntryCollection;
use App\Enums\EntryStatus;
use App\Enums\EventKind;
use App\Enums\EventLevel;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\Province;
use App\Models\Concerns\HasDisciplines;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsEditor;
use App\Observers\EventObserver;
use App\Observers\IndexNowObserver;
use App\Support\Indexability;
use App\Support\SocialLinks;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[ObservedBy([EventObserver::class, IndexNowObserver::class])]
#[Fillable([
    'slug', 'title', 'host_organisation_id', 'venue_id', 'starts_at', 'ends_at',
    'all_day', 'level', 'kind', 'status', 'publication', 'confirmed_at', 'original_starts_at',
    'entries_close_at', 'scoring_registration_url', 'whatsapp_group_url',
    'entry_fee_cents', 'member_fee_cents', 'entry_url', 'contact_email', 'private_contact', 'accepts_platform_entries', 'entry_collection', 'accepts_team_entries', 'team_size', 'entry_payment_instructions', 'capacity',
    'entries_taken', 'round_count', 'target_count', 'stage_count',
    'results_url', 'website_url', 'facebook_url', 'instagram_url', 'whatsapp_url',
    'banner_media_id', 'banner_path', 'description', 'created_by',
    'source', 'last_verified_at', 'import_notes', 'needs_review',
    'last_material_change_at',
    'platform_fee_paid_at', 'platform_fee_reference', 'platform_fee_amount_cents',
    'deadcenter_support', 'deadcenter_support_paid_at', 'deadcenter_support_reference', 'deadcenter_support_amount_cents',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasDisciplines, HasFactory, HasSlug, RecordsEditor, SoftDeletes;

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'all_day' => 'boolean',
            'level' => EventLevel::class,
            'kind' => EventKind::class,
            'status' => EventStatus::class,
            'publication' => EventPublication::class,
            'accepts_platform_entries' => 'boolean',
            'entry_collection' => EntryCollection::class,
            'accepts_team_entries' => 'boolean',
            'team_size' => 'integer',
            'confirmed_at' => 'immutable_datetime',
            'original_starts_at' => 'immutable_datetime',
            'entries_close_at' => 'immutable_datetime',
            'entry_fee_cents' => 'integer',
            'member_fee_cents' => 'integer',
            'capacity' => 'integer',
            'entries_taken' => 'integer',
            'round_count' => 'integer',
            'target_count' => 'integer',
            'stage_count' => 'integer',
            'source' => ListingSource::class,
            'last_verified_at' => 'immutable_datetime',
            'needs_review' => 'boolean',
            'last_material_change_at' => 'immutable_datetime',
            'match_alerts_sent_at' => 'immutable_datetime',
            'platform_fee_paid_at' => 'immutable_datetime',
            'platform_fee_amount_cents' => 'integer',
            'deadcenter_support' => 'boolean',
            'deadcenter_support_paid_at' => 'immutable_datetime',
            'deadcenter_support_amount_cents' => 'integer',
        ];
    }

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    public function entries(): HasMany
    {
        return $this->hasMany(EventEntry::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(EventResult::class);
    }

    public function teamEntries(): HasMany
    {
        return $this->hasMany(TeamEntry::class);
    }

    public function openForPlatformEntries(): bool
    {
        return $this->accepts_platform_entries
            && $this->status === EventStatus::EntriesOpen
            && $this->onSiteEntriesUnlocked()
            && ! $this->entriesClosed();
    }

    /**
     * True when the Match Director's nominated deadline has passed.
     *
     * The field is optional — events without a deadline never enter
     * this branch, which preserves the public-deck matches that have
     * always stayed open until the status flips to Closed. When set,
     * the moment `now()` passes the deadline, new registrations, new
     * online payments and new cash marks are all refused.
     */
    public function entriesClosed(): bool
    {
        return $this->entries_close_at !== null
            && $this->entries_close_at->isPast();
    }

    /**
     * True when the Match Director has published at least one post-
     * payment comms link (scoring-app registration or the WhatsApp
     * group chat) for this match. Lets the entry confirmation hide
     * the whole "What next?" block when the MD has not set either.
     */
    public function hasPostEntryLinks(): bool
    {
        return filled($this->scoring_registration_url)
            || filled($this->whatsapp_group_url);
    }

    public function usesOnSiteEntries(): bool
    {
        return $this->entry_collection === EntryCollection::Paystack
            || (bool) $this->accepts_platform_entries
            || (bool) $this->accepts_team_entries;
    }

    public function openForTeamEntries(): bool
    {
        return $this->accepts_team_entries
            && $this->team_size !== null
            && $this->team_size > 0
            && $this->status === EventStatus::EntriesOpen
            && ! $this->hasPassed()
            && $this->onSiteEntriesUnlocked();
    }

    /**
     * On-site registration (Paystack + platform + team entries) is
     * unlocked either by the host club's recurring Club subscription
     * or by this event's once-off platform fee having been paid.
     */
    public function onSiteEntriesUnlocked(): bool
    {
        if ((bool) $this->hostOrganisation?->allowsClubFeature('on_site_entries')) {
            return true;
        }

        return $this->hasPlatformFeePaid();
    }

    public function hasPlatformFeePaid(): bool
    {
        return $this->platform_fee_paid_at !== null;
    }

    public function hasDeadcenterSupportPaid(): bool
    {
        return $this->deadcenter_support_paid_at !== null;
    }

    /**
     * Where enquiries and team entries for this match are forwarded.
     */
    public function organiserEmail(): ?string
    {
        $email = trim((string) ($this->contact_email ?: $this->hostOrganisation?->email));

        return $email !== '' ? $email : null;
    }

    public function enteredCount(): int
    {
        return $this->entries()->where('status', EntryStatus::Entered)->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->capacity > 0 && $this->enteredCount() >= $this->capacity;
    }

    public function hostOrganisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'host_organisation_id');
    }

    /**
     * Fee this user should be charged for the match, in cents.
     *
     * The member rate applies when the shooter holds an active
     * {@see ClubMember} anywhere in the host's federation — on the
     * federation parent itself (NRL22 runs its own membership desk,
     * so a shooter joins NRL22 directly), or on any sibling child
     * club under that parent (a traditional club that keeps its own
     * register still counts).
     *
     * Without a member fee, without a signed-in user, or without a
     * federation parent on the host, the plain entry fee applies. That
     * preserves the 0% commission clubs deck where matches have no
     * parent organisation and the shooter pays the listed entry fee.
     */
    public function feeCentsForUser(?User $user): int
    {
        $entry = (int) ($this->entry_fee_cents ?? 0);
        $member = $this->member_fee_cents !== null ? (int) $this->member_fee_cents : null;

        if ($member === null || ! $user instanceof User) {
            return $entry;
        }

        $this->loadMissing('hostOrganisation');
        $host = $this->hostOrganisation;

        if ($host === null || $host->parent_id === null) {
            return $entry;
        }

        $federationId = $host->parent_id;

        $hasActiveMembership = ClubMember::query()
            ->where('user_id', $user->id)
            ->whereHas('organisation', fn (Builder $query) => $query
                ->where('id', $federationId)
                ->orWhere('parent_id', $federationId))
            ->active()
            ->exists();

        return $hasActiveMembership ? $member : $entry;
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /**
     * Multi-venue pivot. `events.venue_id` still holds the primary
     * venue for back-compat with importers, filters, JSON-LD, and the
     * map — it must always match the pivot row with the lowest
     * `sort_order`. Use `syncVenues()` to keep both sides consistent.
     */
    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'event_venue')
            ->withPivot(['day_label', 'starts_on', 'sort_order'])
            ->withTimestamps()
            ->orderBy('event_venue.sort_order');
    }

    /**
     * Every venue attached to this match, in display order. Falls
     * back to the single `venue_id` column when the pivot is empty —
     * the dual-read that lets legacy single-venue events keep working
     * while multi-venue rolls out.
     *
     * @return Collection<int, Venue>
     */
    public function allVenues(): Collection
    {
        $this->loadMissing('venues');

        if ($this->venues->isNotEmpty()) {
            return $this->venues->values();
        }

        return $this->venue ? collect([$this->venue]) : collect();
    }

    /**
     * Replace the multi-venue pivot with the supplied rows and keep
     * `events.venue_id` in sync with the primary (lowest sort_order).
     *
     * @param  list<array{venue_id: int, day_label?: string|null, starts_on?: string|\DateTimeInterface|null}>  $rows
     */
    public function syncVenues(array $rows): void
    {
        $payload = [];
        $order = 0;

        foreach ($rows as $row) {
            $venueId = (int) ($row['venue_id'] ?? 0);

            if ($venueId <= 0 || isset($payload[$venueId])) {
                continue;
            }

            $payload[$venueId] = [
                'day_label' => $row['day_label'] ?? null,
                'starts_on' => $row['starts_on'] ?? null,
                'sort_order' => $order++,
            ];
        }

        $this->venues()->sync($payload);

        // Primary venue_id mirrors the first pivot row. Empty pivot
        // clears venue_id — the caller can still set it directly for
        // legacy single-venue writes that never touch the pivot.
        $primary = array_key_first($payload);
        $this->forceFill(['venue_id' => $primary])->save();
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'banner_media_id');
    }

    /**
     * Return the public URL of the event banner, whether it was uploaded
     * directly via the Filament form (banner_path on the "media" disk) or
     * attached through the legacy Media model. Direct uploads win.
     */
    public function bannerUrl(): ?string
    {
        if (filled($this->banner_path)) {
            return Storage::disk('media')->url($this->banner_path);
        }

        return $this->banner?->url();
    }

    /**
     * Image for public cards: the match banner, or the host club / series /
     * federation logo when the event has not uploaded one yet.
     */
    public function coverImageUrl(): ?string
    {
        return $this->bannerUrl()
            ?? $this->hostOrganisation?->logoUrl()
            ?? $this->hostOrganisation?->parent?->logoUrl();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function flags(): BelongsToMany
    {
        return $this->belongsToMany(Flag::class, 'event_flag');
    }

    /**
     * Industry listings sponsoring this match. Public pages only
     * render partners that are still published and listable.
     */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Provider::class, 'event_provider')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('event_provider.sort_order')
            ->orderBy('providers.name');
    }

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_events')->withTimestamps();
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'attachable_id')
            ->where('attachable_type', $this->getMorphClass());
    }

    public function isProvisional(): bool
    {
        return $this->status === EventStatus::Planned;
    }

    /**
     * Whether the event has already run to completion. Uses `ends_at`
     * when set (multi-day matches finish on the last day), otherwise
     * `starts_at`. Cancelled and Completed statuses count as past so
     * the detail page can demote Enter after the fact regardless of
     * date drift on the way to Completion.
     *
     * Date-only events (`all_day`) count as running until the end of
     * their published local day in `config('app.timezone')`. Without
     * that, a Saturday match would be treated as finished from the
     * stroke of midnight on Saturday morning — long before the first
     * shooter has set foot on the range.
     */
    public function hasPassed(): bool
    {
        if (in_array($this->status, [EventStatus::Cancelled, EventStatus::Completed], true)) {
            return true;
        }

        $end = $this->ends_at ?? $this->starts_at;

        if ($end === null) {
            return false;
        }

        if ($this->all_day) {
            $end = $end->timezone((string) config('app.timezone'))->endOfDay();
        }

        return $end->isPast();
    }

    public function confirm(): void
    {
        $this->forceFill([
            'status' => EventStatus::Confirmed,
            'confirmed_at' => now(),
        ])->save();
    }

    public function scopeNotFinished(Builder $query): Builder
    {
        return $query->where(function (Builder $window): void {
            $window->where('starts_at', '>=', now())
                ->orWhere(function (Builder $stillRunning): void {
                    $stillRunning->whereNotNull('ends_at')
                        ->where('ends_at', '>=', now());
                });
        });
    }

    /**
     * Events whose start–end interval meets a window. A multi-day
     * match that began before the window and is still running stays
     * in the window. Date-only values stay date-only on the model.
     */
    public function scopeOverlapping(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->where('starts_at', '<=', $to)
            ->where(function (Builder $window) use ($from): void {
                $window->where('starts_at', '>=', $from)
                    ->orWhere(function (Builder $spans) use ($from): void {
                        $spans->whereNotNull('ends_at')->where('ends_at', '>=', $from);
                    });
            });
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->notFinished()
            ->whereNotIn('status', [
                EventStatus::Draft,
                EventStatus::Cancelled,
                EventStatus::Completed,
            ])
            // Draft clubs/series stay off the public calendar until staff publish them.
            ->whereHas(
                'hostOrganisation',
                fn (Builder $org) => $org->where('status', ListingStatus::Published),
            );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', '!=', EventStatus::Draft);
    }

    public function scopeExcludingVerificationFixtures(Builder $query): Builder
    {
        return $query->where('slug', 'not like', 'verify-%');
    }

    public function scopeMissingOrganiser(Builder $query): Builder
    {
        return $query
            ->notFinished()
            ->where('status', '!=', EventStatus::Draft)
            ->excludingVerificationFixtures()
            ->whereNull('host_organisation_id');
    }

    public function scopeMissingRegistrationLink(Builder $query): Builder
    {
        return $query
            ->upcoming()
            ->excludingVerificationFixtures()
            ->where(function (Builder $query): void {
                $query->whereNull('entry_url')->orWhere('entry_url', '');
            });
    }

    public function scopeMissingSport(Builder $query): Builder
    {
        return $query
            ->upcoming()
            ->excludingVerificationFixtures()
            ->whereDoesntHave('disciplines');
    }

    public function scopeMissingRange(Builder $query): Builder
    {
        return $query
            ->upcoming()
            ->excludingVerificationFixtures()
            ->whereNull('venue_id');
    }

    public function scopeIndexable(Builder $query): Builder
    {
        return Indexability::events($query);
    }

    public function scopeConfirmedOnly(Builder $query): Builder
    {
        return $query->whereIn('status', [
            EventStatus::Confirmed,
            EventStatus::EntriesOpen,
            EventStatus::Full,
        ]);
    }

    public function locationLabel(): string
    {
        // Multi-venue: show a count instead of the primary alone so
        // the card doesn't misrepresent a two-range match. Detail
        // page still enumerates each range in full.
        $venueCount = $this->relationLoaded('venues') ? $this->venues->count() : 0;

        if ($venueCount > 1) {
            $primary = $this->venues->first();
            $primaryLabel = $this->formatVenueLocation($primary);
            $prefix = $primaryLabel === 'Venue TBC' ? ($primary?->name ?? 'Venue TBC') : $primaryLabel;

            return $prefix.' + '.($venueCount - 1).' more';
        }

        return $this->formatVenueLocation($this->venue);
    }

    /**
     * Format a single venue as "town · province-code".
     *
     * Falls back to just the province code when the town is missing
     * or is actually the province name (importer bug), and to
     * "Venue TBC" when neither town nor province is usable. The
     * host organisation is NEVER used here: the card location must
     * describe where the match is held, not who is hosting it.
     */
    private function formatVenueLocation(?Venue $venue): string
    {
        if ($venue === null) {
            return 'Venue TBC';
        }

        $town = $this->sanitiseVenueTown($venue->town);
        $code = $venue->province?->code();

        $label = collect([$town, $code])->filter()->implode(' · ');

        return $label === '' ? 'Venue TBC' : $label;
    }

    /**
     * Treat a town that is actually a province name as missing.
     *
     * Keeps "Gauteng · GP" and "Western Cape · WC" style labels from
     * leaking onto cards when an importer or seeder put the province
     * into the town column. The authoritative province signal is the
     * `province` enum, not the free-text town.
     */
    private function sanitiseVenueTown(?string $town): ?string
    {
        $town = trim((string) $town);

        if ($town === '') {
            return null;
        }

        $normalised = mb_strtolower($town);

        foreach (Province::cases() as $province) {
            if ($normalised === mb_strtolower($province->getLabel())
                || $normalised === $province->value
                || $normalised === str_replace('_', ' ', $province->value)) {
                return null;
            }
        }

        return $town;
    }

    /**
     * Location for public pages. Null when the match has no venue
     * and no host town, so templates can omit the line entirely.
     */
    public function listedLocation(): ?string
    {
        $label = $this->locationLabel();

        return $label === 'Venue TBC' || $label === '' ? null : $label;
    }

    /**
     * Host name for public pages. Null when neither a club nor a
     * range is on the match.
     */
    public function listedHost(): ?string
    {
        $name = $this->hostOrganisation?->name ?? $this->venue?->name;

        return filled($name) ? $name : null;
    }

    /**
     * "Who is putting on this match" for cards / meta lines. Prefers
     * the host organisation, falls back to the venue when a range
     * operator hosts the match themselves (no external club), and
     * gives up to a neutral placeholder when neither exists.
     */
    public function hostDisplayName(): string
    {
        return $this->hostOrganisation?->name
            ?? $this->venue?->name
            ?? 'Independent match';
    }

    public function publicUrl(): string
    {
        return route('events.show', $this->slug);
    }

    /**
     * Social links for the public match page. The event's own URLs
     * win per platform; any slot the event left blank falls back to
     * the host organisation, so a Royal Flush match without its own
     * Facebook page still links through to the series page.
     *
     * @return list<array{key: 'website'|'facebook'|'instagram'|'whatsapp', label: string, url: string}>
     */
    public function socialLinks(): array
    {
        $host = $this->hostOrganisation;

        return SocialLinks::merged(
            [
                'website_url' => $this->website_url,
                'facebook_url' => $this->facebook_url,
                'instagram_url' => $this->instagram_url,
                'whatsapp_url' => $this->whatsapp_url,
            ],
            $host === null ? [] : [
                'website_url' => $host->website_url,
                'facebook_url' => $host->facebook_url,
                'instagram_url' => $host->instagram_url,
                'whatsapp_url' => $host->whatsapp_url,
            ],
        );
    }

    public function schemaId(): string
    {
        return $this->publicUrl().'#event';
    }

    /**
     * Phase C — desk completeness score for directors. Each missing
     * field becomes a short hint under the progress bar so they know
     * what to fix before staff have to chase them.
     *
     * @return array{percent: int, hints: list<string>}
     */
    public function listingCompleteness(): array
    {
        $checks = [
            'Pick a range' => filled($this->venue_id),
            'Add fee or entry link' => $this->entry_fee_cents !== null
                || filled($this->entry_url)
                || $this->accepts_platform_entries === true,
            'Add description' => filled($this->description),
            'Add banner' => filled($this->banner_path) || filled($this->banner_media_id),
            'Registration link' => filled($this->entry_url) || $this->accepts_platform_entries === true,
        ];

        $total = count($checks);
        $done = count(array_filter($checks));
        $hints = [];

        foreach ($checks as $label => $ok) {
            if (! $ok) {
                $hints[] = $label;
            }
        }

        return [
            'percent' => $total === 0 ? 0 : (int) round(($done / $total) * 100),
            'hints' => array_slice($hints, 0, 3),
        ];
    }
}
