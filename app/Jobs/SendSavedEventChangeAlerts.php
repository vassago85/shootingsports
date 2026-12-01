<?php

namespace App\Jobs;

use App\Enums\EmailCategory;
use App\Mail\SavedEventChanged;
use App\Models\Event;
use App\Models\EventChangeNotice;
use App\Models\EventChangeNoticeRecipient;
use App\Models\User;
use App\Support\EmailPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Fans the "saved event changed" alert out to every eligible saver.
 *
 * Eligibility: the event is published, the user has saved it, and
 * their EmailCategory::SavedChangeAlerts flag is still on.
 *
 * Idempotency: (event_id, change_hash) is unique. A retried job finds
 * the existing EventChangeNotice row and skips the create. Per-user
 * delivery is recorded in event_change_notice_recipients with the
 * same unique constraint so a retried chunk cannot double-mail
 * anybody — the insert fails and the recipient is skipped.
 */
class SendSavedEventChangeAlerts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $eventId,
        public readonly string $changeHash,
        /** @var array<int, array{label: string, from: string, to: string}> */
        public readonly array $changes,
        public readonly bool $cancelled,
    ) {}

    public function handle(): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null) {
            return;
        }

        $notice = EventChangeNotice::query()->firstOrCreate(
            [
                'event_id' => $event->id,
                'change_hash' => $this->changeHash,
            ],
            [
                'diff' => $this->changes,
            ],
        );

        // Chunk the pivot so a popular match with hundreds of savers
        // does not hold every user row in memory. Each chunk records
        // the recipient row before dispatching mail so a mid-chunk
        // crash resumes cleanly.
        $event->savedByUsers()
            ->select('users.id', 'users.email', 'users.name', 'users.emails_marketing_enabled', 'users.emails_saved_change_alerts_enabled')
            ->chunkById(500, function ($users) use ($event, $notice): void {
                foreach ($users as $user) {
                    if (! $user instanceof User) {
                        continue;
                    }

                    if (! EmailPreferences::canSend($user, EmailCategory::SavedChangeAlerts)) {
                        continue;
                    }

                    // firstOrCreate's SELECT-then-INSERT path races
                    // with a concurrent run of this job, but the
                    // (notice, user) unique index on the table is the
                    // real guard — the second writer's INSERT fails
                    // and nothing is double-mailed. `wasRecentlyCreated`
                    // tells us whether THIS call owns the send.
                    $recipient = EventChangeNoticeRecipient::firstOrCreate(
                        [
                            'event_change_notice_id' => $notice->id,
                            'user_id' => $user->id,
                        ],
                        [
                            'notified_at' => now(),
                        ],
                    );

                    if (! $recipient->wasRecentlyCreated) {
                        continue;
                    }

                    Mail::to($user->email)->queue(new SavedEventChanged(
                        user: $user,
                        event: $event,
                        changes: $this->changes,
                        cancelled: $this->cancelled,
                    ));
                }
            });
    }
}
