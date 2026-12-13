<?php

namespace App\Livewire;

use App\Models\Event;
use App\Models\User;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

/**
 * Once-off event unlock (price in config/platform-fees.php). A match organiser whose club is not on
 * the recurring Club subscription can pay this one-off fee to switch
 * on Paystack / on-site registration for a single event.
 *
 * Gated by:
 *   - EVENT_PLATFORM_FEE_ENABLED (config('platform-fees.enabled'))
 *   - A rand amount in config/platform-fees.php
 *   - A signed-in user who may manage events for the host club
 */
#[Layout('components.layouts.public', ['title' => 'Event once-off fee'])]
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

        if (! $user instanceof User || ! $this->ready()) {
            return;
        }

        if (! $this->canPayFor($user, $this->event)) {
            return;
        }

        if ($this->event->hasPlatformFeePaid()) {
            return;
        }

        $amount = (int) config('platform-fees.pricing.once_off_event.amount_cents');
        $reference = 'evt-fee-'.$this->event->id.'-'.Str::lower(Str::random(8));

        // Reserve the reference before we hand off so the webhook can
        // match the row even if the callback never fires.
        $this->event->forceFill([
            'platform_fee_reference' => $reference,
            'platform_fee_amount_cents' => $amount,
        ])->save();

        try {
            $init = $paystack->initializeOneOffTransaction(
                email: (string) $user->email,
                amountCents: $amount,
                callbackUrl: route('paystack.callback'),
                reference: $reference,
                metadata: [
                    'purpose' => 'event_platform_fee',
                    'event_id' => $this->event->id,
                    'user_id' => $user->id,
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
        return view('livewire.event-platform-fee-checkout', [
            'ready' => $this->ready(),
            'pricing' => config('platform-fees.pricing.once_off_event'),
        ]);
    }

    public function ready(): bool
    {
        $amount = config('platform-fees.pricing.once_off_event.amount_cents');

        return (bool) config('platform-fees.enabled')
            && is_int($amount) && $amount >= 100
            && filled(config('services.paystack.secret_key'));
    }

    private function canPayFor(User $user, Event $event): bool
    {
        if ($user->is_staff) {
            return true;
        }

        $event->loadMissing('hostOrganisation');
        $organisation = $event->hostOrganisation;

        if ($organisation === null) {
            // A host-less event cannot be charged for a one-off unlock:
            // we have no club context to bind the payment to.
            return false;
        }

        return $user->canManageOrganisationEvents($organisation)
            || $user->administersOrganisation($organisation);
    }
}
