<?php

namespace App\Mail;

use App\Models\FirearmEnquiryUpdate;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pro-shooter reminder emailed when a firearm-enquiry update is logged
 * (by the shooter or by staff on their behalf). This is a notepad
 * nudge, not a SAPS integration — the body is whatever the shooter
 * typed in.
 */
class FirearmEnquiryReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public FirearmEnquiryUpdate $update,
    ) {}

    public function envelope(): Envelope
    {
        $reference = $this->update->reference !== null && $this->update->reference !== ''
            ? ' ('.$this->update->reference.')'
            : '';

        return new Envelope(
            subject: 'Firearm enquiry update'.$reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.firearm-enquiry-reminder',
            with: [
                'user' => $this->user,
                'update' => $this->update,
                'statusLabel' => FirearmEnquiryUpdate::STATUSES[$this->update->status] ?? $this->update->status,
            ],
        );
    }
}
