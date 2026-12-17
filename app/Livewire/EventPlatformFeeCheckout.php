<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\User;
use App\Services\Paystack\EventOrganiserFeeQuote;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

/**
 * Organiser checkout for one event (prices in config/platform-fees.php).
 *
 * An unpaid club pays the once-off unlock. DeadCenter admin and support
 * is a separate line, added only when the organiser opted in on the
 * event. A subscribed club that opts in pays that line alone. Paper
 * scoring leaves the opt-in off.
 *
 * Gated by:
 *   - EVENT_PLATFORM_FEE_ENABLED (config('platform-fees.enabled'))
 *   - A rand amount in config/platform-fees.php for each line that is due
 *   - A signed-in user who may manage events for the host club
 */
#[Layout('components.layouts.public', ['title' => 'Event fee'])]
class EventPlatformFeeCheckout extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless(config('platform-fees.enabled'), 404);
        abort_unless($this->canPayFor($user, $event), 403);

        $this->event = $event;
    }

    public function checkout(PaystackClient $paystack): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $this->configured()) {
            return;
        }

        if (! $this->canPayFor($user, $this->event)) {
            return;
        }

        $quote = EventOrganiserFeeQuote::for($this->event);

        if ($quote->lines === []) {
            return;
        }

        $reference = 'evt-fee-'.$this->event->id.'-'.Str::lower(Str::random(8));
        $fill = [];

        $onceOff = $quote->line('once_off_event');

        if ($onceOff !== null) {
            $fill['platform_fee_reference'] = $reference;
            $fill['platform_fee_amount_cents'] = $onceOff->amountCents;
        }

        $deadcenter = $quote->line('deadcenter_support');

        if ($deadcenter !== null) {
            $fill['deadcenter_support_reference'] = $reference;
            $fill['deadcenter_support_amount_cents'] = $deadcenter->amountCents;
        }

        // Reserve the reference before we hand off so the webhook can
        // match the row even if the callback never fires.
        $this->event->forceFill($fill)->save();

        $lines = array_map(
            fn ($line): array => [
                'code' => $line->code,
                'amount_cents' => $line->amountCents,
            ],
            $quote->lines,
        );

        try {
            $init = $paystack->initializeOneOffTransaction(
                email: (string) $user->email,
                amountCents: $quote->totalCents(),
                callbackUrl: route('paystack.callback'),
                reference: $reference,
                metadata: [
                    'purpose' => 'event_platform_fee',
                    'event_id' => $this->event->id,
                    'user_id' => $user->id,
                    'lines' => $lines,
                ],
            );
        } catch (RuntimeException|\Throwable $e) {
            report($e);
            session()->flash('status', 'Could not start checkout. Try again in a minute, or email us if it keeps failing.');

            return;
        }

        $this->redirect($init['authorization_url'], navigate: false);
    }

    public function render(): View
    {
        $quote = EventOrganiserFeeQuote::for($this->event);

        return view('livewire.event-platform-fee-checkout', [
            'configured' => $this->configured(),
            'lines' => $quote->lines,
            'totalCents' => $quote->totalCents(),
            'onceOffSummary' => $quote->includes('once_off_event')
                ? (string) config('platform-fees.pricing.once_off_event.summary')
                : null,
            'intro' => $this->intro($quote),
        ]);
    }

    public function configured(): bool
    {
        $onceOff = (int) config('platform-fees.pricing.once_off_event.amount_cents');
        $deadcenter = (int) config('platform-fees.pricing.deadcenter_support.amount_cents');

        return (bool) config('platform-fees.enabled')
            && filled(config('services.paystack.secret_key'))
            && ($onceOff >= 100 || $deadcenter >= 100);
    }

    private function intro(EventOrganiserFeeQuote $quote): string
    {
        if ($quote->includes('once_off_event') && $quote->includes('deadcenter_support')) {
            return 'This checkout is the once-off unlock plus DeadCenter admin and support. Shooter entry fees are separate.';
        }

        if ($quote->includes('deadcenter_support')) {
            return 'This checkout is DeadCenter admin and support for this event. Paper scoring does not use this fee. Shooter entry fees are separate.';
        }

        return 'Unlock Paystack and on-site registration for this one event without taking out the full Club subscription.';
    }

    private function canPayFor(User $user, Event $event): bool
    {
        if ($user->is_staff) {
            return true;
        }

        $event->loadMissing('hostOrganisation');
        $organisation = $event->hostOrganisation;

        if ($organisation === null) {
            // A host-less event cannot be charged: we have no club
            // context to bind the payment to.
            return false;
        }

        return $user->canManageOrganisationEvents($organisation)
            || $user->administersOrganisation($organisation);
    }
}
