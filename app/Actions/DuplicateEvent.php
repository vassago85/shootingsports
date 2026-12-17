<?php

namespace App\Actions;

use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Enums\ListingSource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Create a private draft that copies the reusable detail of an
 * existing event. The original is untouched. The draft starts with
 * no date — the organiser must pick a new date before submitting,
 * which keeps the two rows from accidentally occupying the same slot.
 *
 * Authorisation: the acting user must be staff OR their organisations
 * must include the event's host. Anyone else gets a 403; the action
 * is the single gatekeeper so a UI-only check (Filament visible())
 * cannot leak the capability.
 *
 * The draft runs through {@see ApproveSubmittedMatch} the
 * same way a direct submission does, so there is one approval flow for
 * both new and duplicated events.
 */
class DuplicateEvent
{
    public function __invoke(Event $event, User $actor): Event
    {
        if (! $this->authorise($event, $actor)) {
            throw new AuthorizationException('You can only duplicate events your clubs host.');
        }

        return DB::transaction(function () use ($event, $actor): Event {
            $draft = $event->replicate([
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
            ]);

            $draft->fill([
                'slug' => $this->uniqueSlug($event->title),
                'starts_at' => null,
                'ends_at' => null,
                'status' => EventStatus::Draft,
                'publication' => EventPublication::Draft,
                'source' => ListingSource::Submission,
                'created_by' => $actor->id,
            ]);

            $draft->save();

            // Disciplines, flags and extra venues are pivot data — the
            // replicate() above only copies column values. Re-sync
            // them explicitly so the draft inherits the taxonomy of
            // the source event without back-editing the original.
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
        });
    }

    private function authorise(Event $event, User $actor): bool
    {
        if ($actor->is_staff) {
            return true;
        }

        if ($event->host_organisation_id === null) {
            return false;
        }

        return $actor->organisations()
            ->whereKey($event->host_organisation_id)
            ->exists();
    }

    private function uniqueSlug(?string $title): string
    {
        $base = Str::slug((string) ($title ?? 'event')).'-copy';

        $slug = $base;
        $suffix = 2;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
