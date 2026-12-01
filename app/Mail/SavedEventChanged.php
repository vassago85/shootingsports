<?php

namespace App\Mail;

use App\Jobs\SendSavedEventChangeAlerts;
use App\Models\Event;
use App\Models\User;
use App\Observers\EventObserver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "A saved event has changed" alert. Dispatched from
 * {@see SendSavedEventChangeAlerts} when a published
 * material change (date, time, venue, or cancellation) hits a saved
 * event. The caller is responsible for checking the recipient's
 * EmailCategory::SavedChangeAlerts flag before queuing.
 *
 * The `$changes` payload is the pre-computed human-readable diff so
 * the mail template does not have to re-derive it from two Event
 * states — the diff was already assembled inside the observer.
 *
 * @see EventObserver::updating()
 */
class SavedEventChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, from: string, to: string}>  $changes
     */
    public function __construct(
        public User $user,
        public Event $event,
        public array $changes,
        public bool $cancelled,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->cancelled
            ? 'Cancelled: '.($this->event->title ?? 'a match you saved')
            : 'Update to a match you saved: '.($this->event->title ?? '');

        return new Envelope(
            subject: $subject,
            to: [$this->user->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.saved-event-changed',
            with: [
                'user' => $this->user,
                'event' => $this->event,
                'changes' => $this->changes,
                'cancelled' => $this->cancelled,
            ],
        );
    }
}
