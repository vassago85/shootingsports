<?php

namespace App\Services\Paystack;

use App\Models\Event;

/**
 * What the organiser still owes for one event.
 *
 * The once-off unlock is owed when the host is not on the club
 * subscription and this event has not paid it. DeadCenter admin and
 * support is owed only when the organiser opted in and has not paid
 * that line. Paper scoring leaves the opt-in off, so that line is absent.
 */
final readonly class EventOrganiserFeeQuote
{
    /**
     * @param  list<EventOrganiserFeeLine>  $lines
     */
    public function __construct(public array $lines) {}

    public static function for(Event $event): self
    {
        $lines = [];

        if (self::owesOnceOff($event)) {
            $cents = (int) config('platform-fees.pricing.once_off_event.amount_cents');

            if ($cents >= 100) {
                $lines[] = new EventOrganiserFeeLine(
                    code: 'once_off_event',
                    label: (string) config('platform-fees.pricing.once_off_event.display'),
                    amountCents: $cents,
                );
            }
        }

        if (self::owesDeadcenterSupport($event)) {
            $cents = (int) config('platform-fees.pricing.deadcenter_support.amount_cents');

            if ($cents >= 100) {
                $lines[] = new EventOrganiserFeeLine(
                    code: 'deadcenter_support',
                    label: (string) config('platform-fees.pricing.deadcenter_support.line'),
                    amountCents: $cents,
                );
            }
        }

        return new self($lines);
    }

    public function totalCents(): int
    {
        return array_sum(array_map(
            fn (EventOrganiserFeeLine $line): int => $line->amountCents,
            $this->lines,
        ));
    }

    public function includes(string $code): bool
    {
        return $this->line($code) instanceof EventOrganiserFeeLine;
    }

    public function line(string $code): ?EventOrganiserFeeLine
    {
        foreach ($this->lines as $line) {
            if ($line->code === $code) {
                return $line;
            }
        }

        return null;
    }

    private static function owesOnceOff(Event $event): bool
    {
        if ($event->hasPlatformFeePaid()) {
            return false;
        }

        $event->loadMissing('hostOrganisation');

        if ((bool) $event->hostOrganisation?->allowsClubFeature('on_site_entries')) {
            return false;
        }

        return true;
    }

    private static function owesDeadcenterSupport(Event $event): bool
    {
        return (bool) $event->deadcenter_support
            && ! $event->hasDeadcenterSupportPaid();
    }
}
