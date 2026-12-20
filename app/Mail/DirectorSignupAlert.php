<?php

namespace App\Mail;

use App\Mail\Concerns\FromShootingSports;
use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DirectorSignupAlert extends Mailable implements ShouldQueue
{
    use FromShootingSports, Queueable, SerializesModels;

    public function __construct(
        public User $director,
        public Event $event,
        public string $kind,
        public string $who,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->kind) {
            'entered' => 'New entry: '.$this->event->title,
            'withdrawn' => 'Entry withdrawn: '.$this->event->title,
            'team' => 'Team entry: '.$this->event->title,
            default => 'Match signup: '.$this->event->title,
        };

        return new Envelope(
            from: $this->shootingSportsFrom(),
            subject: $subject,
            to: [$this->director->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.director-signup-alert',
        );
    }
}
