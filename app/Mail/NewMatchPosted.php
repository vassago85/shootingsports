<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\User;
use App\Services\Alerts\AnnounceNewMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent by {@see AnnounceNewMatch} when a newly listed match matches
 * a follow or a saved search. Dispatch is gated on
 * EmailCategory::MatchAlerts.
 */
class NewMatchPosted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Event $event,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New match: '.($this->event->title ?? 'a match you follow'),
            to: [$this->user->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-match-posted',
            with: [
                'user' => $this->user,
                'event' => $this->event,
            ],
        );
    }
}
