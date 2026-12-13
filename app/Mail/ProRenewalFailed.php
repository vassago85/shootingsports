<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent on Paystack's `invoice.payment_failed` webhook for a shooter
 * Pro subscription. Transactional, so it ignores marketing opt-outs.
 * Pro is not revoked here: the renewal never extended
 * plan_expires_at, so HasPlan::isPro() lapses on its own unless
 * Paystack's retry or a card update succeeds first.
 */
class ProRenewalFailed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Shooting Sports Pro renewal did not go through',
            to: [$this->user->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.pro-renewal-failed',
            with: [
                'user' => $this->user,
            ],
        );
    }
}
