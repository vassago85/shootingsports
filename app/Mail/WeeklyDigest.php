<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Monday summary of matches in the coming week for clubs and sports
 * the shooter follows. Gated on EmailCategory::WeeklyDigest.
 */
class WeeklyDigest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  list<int>  $eventIds
     */
    public function __construct(
        public User $user,
        public array $eventIds,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Matches for you this week',
            to: [$this->user->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.weekly-digest',
            with: [
                'user' => $this->user,
                'events' => $this->events(),
            ],
        );
    }

    /**
     * @return Collection<int, Event>
     */
    public function events(): Collection
    {
        if ($this->eventIds === []) {
            return collect();
        }

        return Event::query()
            ->with(['venue', 'hostOrganisation'])
            ->whereIn('id', $this->eventIds)
            ->orderBy('starts_at')
            ->get();
    }
}
