<?php

namespace App\Mail;

use App\Models\ProviderSpecial;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pro-only email that lands when a supplier the shooter follows posts
 * a new special. Free followers keep the follow — they just don't get
 * the mail.
 */
class NewSupplierSpecial extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ProviderSpecial $special,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->special->provider?->name
                ? $this->special->provider->name.': '.$this->special->title
                : 'New supplier special',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-supplier-special',
            with: [
                'user' => $this->user,
                'special' => $this->special,
                'provider' => $this->special->provider,
            ],
        );
    }
}
