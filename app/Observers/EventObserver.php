<?php

namespace App\Observers;

use App\Enums\EmailCategory;
use App\Enums\EventPublication;
use App\Enums\EventStatus;
use App\Jobs\SendPushNotification;
use App\Jobs\SendSavedEventChangeAlerts;
use App\Mail\MatchEntriesOpen;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use App\Services\Alerts\AnnounceNewMatch;
use App\Support\EmailPreferences;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Fans event-level changes out to every shooter who saved the event.
 *
 * Two transitions matter today:
 *
 * - A material change (date, time, venue, cancellation) to an event
 *   that is already on the public calendar triggers a single
 *   {@see SendSavedEventChangeAlerts} job. One email per saver per
 *   change — idempotent via the event_change_notices table so a
 *   retry does not re-mail anyone. A draft edit, a description tweak,
 *   or the first-time publication does NOT fire this alert.
 * - {@see EventStatus::EntriesOpen}: the "entries just opened" alert.
 *   Push + email, gated by the EmailCategory::MatchAlerts flag per
 *   recipient. Idempotent via a `entries_opened_notified_at` column on
 *   the saved_events pivot so flipping the status back and forward in
 *   admin or desk doesn't re-page the same shooter.
 */
class EventObserver
{
    /**
     * Fields that constitute a "material" change for the mobile feed's
     * change badge AND the saved-event change alert. A description
     * tweak or banner swap deliberately does not flip this clock —
     * only date, venue, and status move it.
     */
    private const MATERIAL_KEYS = ['starts_at', 'ends_at', 'venue_id', 'status'];

    /**
     * Pre-change snapshots keyed by event id. Set in updating(), read
     * once in updated(), then cleared. Keyed per-id so nested saves
     * on different events do not clobber each other.
     *
     * Static because Laravel resolves a fresh observer instance via
     * the container for every model event, so instance state would be
     * lost between updating() and updated().
     *
     * @var array<int, array{material: array<string, mixed>, publication: ?string}>
     */
    private static array $snapshots = [];

    public function saving(Event $event): void
    {
        // Payment is the record that support was bought. Turning the
        // opt-in off after that would hide a paid line.
        if ($event->hasDeadcenterSupportPaid() && ! $event->deadcenter_support) {
            $event->deadcenter_support = true;
        }

        if (! $event->isDirty(['entry_collection', 'accepts_platform_entries', 'accepts_team_entries'])) {
            return;
        }

        if (! $event->usesOnSiteEntries()) {
            return;
        }

        // The once-off event unlock overrides the club subscription
        // check: the event has already paid for its own on-site
        // registration.
        if ($event->hasPlatformFeePaid()) {
            return;
        }

        $organisation = $event->hostOrganisation;

        if (! $organisation instanceof Organisation && filled($event->host_organisation_id)) {
            $organisation = Organisation::query()->find($event->host_organisation_id);
        }

        if ($organisation instanceof Organisation && $organisation->allowsClubFeature('on_site_entries')) {
            return;
        }

        throw ValidationException::withMessages([
            'entry_collection' => 'On-site entries are part of the club subscription, or the '.config('platform-fees.pricing.once_off_event.display').' event fee for this event.',
        ]);
    }

    public function updating(Event $event): void
    {
        $materialDirty = false;

        foreach (self::MATERIAL_KEYS as $key) {
            if ($event->isDirty($key)) {
                // Set the timestamp on the same UPDATE query — no
                // extra round-trip, no second observer firing.
                $event->last_material_change_at = now();

                $materialDirty = true;

                break;
            }
        }

        // Capture pre-change material values so updated() can build a
        // human-readable diff for the change alert. We also stash the
        // ORIGINAL publication state so updated() can tell "edit on a
        // live match" (alert) apart from "first-time publish" (which
        // AnnounceNewMatch already covers). Only snapshot when a
        // material field actually moved — avoids per-save allocation
        // on description-only edits, which are the common case.
        if ($materialDirty && $event->exists && $event->id !== null) {
            $originals = [];

            foreach (self::MATERIAL_KEYS as $key) {
                $originals[$key] = $event->getOriginal($key);
            }

            $originalPublication = $event->getOriginal('publication');
            $originalPublication = $originalPublication instanceof EventPublication
                ? $originalPublication->value
                : (is_string($originalPublication) ? $originalPublication : null);

            self::$snapshots[$event->id] = [
                'material' => $originals,
                'publication' => $originalPublication,
            ];
        }
    }

    public function updated(Event $event): void
    {
        $isFirstPublication = $this->justBecameListable($event);

        if ($event->wasChanged('status') && $event->status === EventStatus::EntriesOpen) {
            $this->fanOutEntriesOpen($event);
        }

        if ($event->wasChanged('status') && $event->status === EventStatus::Cancelled) {
            $previousStatus = $event->getOriginal('status');
            $previousStatus = $previousStatus instanceof EventStatus
                ? $previousStatus
                : EventStatus::tryFrom((string) $previousStatus);

            if ($previousStatus !== EventStatus::Cancelled) {
                $this->fanOutCancelled($event);
            }
        }

        if ($isFirstPublication) {
            app(AnnounceNewMatch::class)->announce($event);

            // The announce path owns the alert for a first-time
            // publication. Do NOT also send a change alert — "this
            // moved" copy on a match that was never previously
            // visible is confusing.
            unset(self::$snapshots[$event->id]);

            return;
        }

        $snapshot = self::$snapshots[$event->id] ?? null;
        unset(self::$snapshots[$event->id]);

        if ($snapshot === null) {
            return;
        }

        if (! $this->isPubliclyListed($event, $snapshot['publication'])) {
            return;
        }

        $changes = $this->buildChanges($event, $snapshot['material']);

        if ($changes === []) {
            return;
        }

        $cancelled = $event->status === EventStatus::Cancelled
            && $this->statusValue($snapshot['material']['status'] ?? null) !== EventStatus::Cancelled->value;

        $hash = hash('sha256', json_encode([
            'event' => $event->id,
            'starts_at' => (string) $event->starts_at,
            'ends_at' => (string) $event->ends_at,
            'venue_id' => $event->venue_id,
            'status' => $event->status?->value,
        ], JSON_THROW_ON_ERROR));

        SendSavedEventChangeAlerts::dispatch(
            eventId: $event->id,
            changeHash: $hash,
            changes: $changes,
            cancelled: $cancelled,
        );
    }

    /**
     * A match alerts the first time it moves onto the public calendar:
     * out of draft, cancelled, or completed, or out of review.
     * Edits to a match that is already listed do not send again.
     */
    private function justBecameListable(Event $event): bool
    {
        if ($event->match_alerts_sent_at !== null) {
            return false;
        }

        if ($event->wasChanged('status')) {
            $previous = $event->getOriginal('status');
            $previous = $previous instanceof EventStatus ? $previous : EventStatus::tryFrom((string) $previous);

            if (in_array($previous, [EventStatus::Draft, EventStatus::Cancelled, EventStatus::Completed], true)) {
                return true;
            }
        }

        if ($event->wasChanged('publication')) {
            $previous = $event->getOriginal('publication');
            $previous = $previous instanceof EventPublication ? $previous : EventPublication::tryFrom((string) $previous);

            if (in_array($previous, [EventPublication::PendingReview, EventPublication::Rejected], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A change alert only fires if the event was on the public
     * calendar BEFORE the change (so savers could reasonably be
     * expecting it to run) AND is still a listable row after.
     */
    private function isPubliclyListed(Event $event, ?string $originalPublication): bool
    {
        // Pre-change publication must have been public. Null is
        // treated as public too — legacy rows with no publication
        // enum set were listed on the calendar and should still fire
        // change alerts.
        $preWasHidden = $originalPublication !== null && in_array(
            EventPublication::tryFrom($originalPublication),
            [EventPublication::Draft, EventPublication::PendingReview, EventPublication::Rejected],
            true,
        );

        if ($preWasHidden) {
            return false;
        }

        // A draft still gets alerted when it's a cancellation of
        // what used to be a public match, because the status flip
        // itself is the material change. Everything else must have
        // its publication currently public too.
        $currentPublication = $event->publication instanceof EventPublication
            ? $event->publication
            : EventPublication::tryFrom((string) $event->publication);

        if ($currentPublication instanceof EventPublication && in_array(
            $currentPublication,
            [EventPublication::Draft, EventPublication::PendingReview, EventPublication::Rejected],
            true,
        )) {
            return false;
        }

        return true;
    }

    /**
     * Human-readable diff for the mail body.
     *
     * @param  array<string, mixed>  $before
     * @return array<int, array{label: string, from: string, to: string}>
     */
    private function buildChanges(Event $event, array $before): array
    {
        $tz = (string) config('app.timezone');
        $out = [];

        if ($event->wasChanged('starts_at')) {
            $out[] = [
                'label' => 'Starts',
                'from' => $this->formatDate($before['starts_at'] ?? null, $tz),
                'to' => $this->formatDate($event->starts_at, $tz),
            ];
        }

        if ($event->wasChanged('ends_at')) {
            $out[] = [
                'label' => 'Ends',
                'from' => $this->formatDate($before['ends_at'] ?? null, $tz),
                'to' => $this->formatDate($event->ends_at, $tz),
            ];
        }

        if ($event->wasChanged('venue_id')) {
            $fromVenue = isset($before['venue_id']) && $before['venue_id'] !== null
                ? Venue::query()->find((int) $before['venue_id'])?->name
                : null;
            $toVenue = $event->venue_id !== null
                ? Venue::query()->find($event->venue_id)?->name
                : null;
            $out[] = [
                'label' => 'Venue',
                'from' => $fromVenue ?? '—',
                'to' => $toVenue ?? '—',
            ];
        }

        if ($event->wasChanged('status')) {
            $fromStatus = $this->statusLabel($before['status'] ?? null);
            $toStatus = $event->status?->getLabel();
            $out[] = [
                'label' => 'Status',
                'from' => $fromStatus ?? '—',
                'to' => $toStatus ?? '—',
            ];
        }

        return $out;
    }

    private function statusValue(mixed $value): ?string
    {
        if ($value instanceof EventStatus) {
            return $value->value;
        }

        return $value === null ? null : (string) $value;
    }

    private function statusLabel(mixed $value): ?string
    {
        $enum = $value instanceof EventStatus
            ? $value
            : ($value === null ? null : EventStatus::tryFrom((string) $value));

        return $enum?->getLabel();
    }

    private function formatDate(mixed $value, string $tz): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        try {
            return Carbon::parse($value)->timezone($tz)->format('l, j F Y H:i');
        } catch (\Throwable) {
            return '—';
        }
    }

    /**
     * Cancellation push. Every saver (Free and Pro) gets one, because
     * a cancelled match is a plan change the shooter has to see. The
     * email change alert runs in parallel to this via the
     * SendSavedEventChangeAlerts job — push is the lock-screen notice,
     * the mail is the written confirmation with the full change list.
     */
    private function fanOutCancelled(Event $event): void
    {
        $title = 'Match cancelled';
        $body = sprintf('%s has been cancelled.', $event->title ?? 'A saved match');

        $data = [
            'type' => 'event.cancelled',
            'event_id' => $event->id,
            'event_slug' => $event->slug,
        ];

        $event->savedByUsers()
            ->select('users.id')
            ->chunkById(500, function ($users) use ($title, $body, $data): void {
                foreach ($users as $user) {
                    SendPushNotification::dispatch(
                        userId: $user->id,
                        title: $title,
                        body: $body,
                        data: $data,
                    );
                }
            });
    }

    /**
     * Entries-open blast. Every Pro saver gets a push and, if
     * MatchAlerts is on, an email. Free savers keep the save but do
     * not receive this notice — entries-open is a premium alert.
     * The pivot timestamp blocks a re-blast if staff flip the status
     * back and forward; only Pro users are marked as notified so a
     * Free user who later upgrades still gets the next flip.
     */
    private function fanOutEntriesOpen(Event $event): void
    {
        $title = 'Entries open';
        $body = sprintf('Entries just opened for %s.', $event->title ?? 'a match you saved');

        $data = [
            'type' => 'event.entries_open',
            'event_id' => $event->id,
            'event_slug' => $event->slug,
        ];

        // Query the pivot directly: we need user_ids that haven't been
        // notified yet, in chunks, without hydrating the full Event
        // relation every iteration.
        DB::table('saved_events')
            ->where('event_id', $event->id)
            ->whereNull('entries_opened_notified_at')
            ->orderBy('user_id')
            ->chunk(500, function ($pivots) use ($event, $title, $body, $data): void {
                $userIds = $pivots->pluck('user_id');

                $users = User::query()->whereIn('id', $userIds)->get();
                $proUserIds = [];

                foreach ($users as $user) {
                    if (! $user->isPro()) {
                        continue;
                    }

                    $proUserIds[] = $user->id;

                    SendPushNotification::dispatch(
                        userId: $user->id,
                        title: $title,
                        body: $body,
                        data: $data,
                    );

                    if (EmailPreferences::canSend($user, EmailCategory::MatchAlerts)) {
                        Mail::to($user)->queue(new MatchEntriesOpen($user, $event));
                    }
                }

                if ($proUserIds !== []) {
                    DB::table('saved_events')
                        ->where('event_id', $event->id)
                        ->whereIn('user_id', $proUserIds)
                        ->update(['entries_opened_notified_at' => now()]);
                }
            });
    }
}
