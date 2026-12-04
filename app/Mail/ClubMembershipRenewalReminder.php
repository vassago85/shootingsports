<?php

namespace App\Mail;

use App\Mail\Concerns\FromShootingSports;
use App\Models\ClubMember;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Sent to a club member ahead of their membership expiring. The
 * `daysUntilExpiry` value is the reminder threshold that triggered
 * this send (30, 14 or 7), not the exact day count — that lets the
 * email copy stay stable across clock-skew and weekend scheduler
 * misses.
 */
class ClubMembershipRenewalReminder extends Mailable implements ShouldQueue
{
    use FromShootingSports, Queueable, SerializesModels;

    public function __construct(
        public ClubMember $member,
        public int $daysUntilExpiry,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->shootingSportsFrom(),
            subject: 'Your '.$this->member->organisation->name.' membership expires soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.club-membership-renewal-reminder',
            with: [
                'renewalLink' => $this->renewalResponseUrl(),
            ],
        );
    }

    /**
     * Signed link to the public renewal-response page. Valid for 60
     * days past the member's expiry so the reminder works even if
     * the member opens it well after the deadline (and still long
     * enough to resign without secretary intervention).
     */
    private function renewalResponseUrl(): string
    {
        $expiresAt = $this->member->expires_at !== null
            ? CarbonImmutable::parse($this->member->expires_at->toDateString())->addDays(60)
            : CarbonImmutable::now()->addDays(60);

        return URL::temporarySignedRoute(
            'membership.renewal.show',
            $expiresAt,
            ['member' => $this->member->id],
        );
    }
}
