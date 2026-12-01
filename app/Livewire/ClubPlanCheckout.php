<?php

namespace App\Livewire;

use App\Models\Organisation;
use App\Models\User;
use App\Services\Paystack\ClubSubscriptionApplier;
use App\Services\Paystack\PaystackClient;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Club subscription page. Separate from shooter Pro on /upgrade.
 * Checkout stays closed until CLUB_PLANS_ENABLED is on and the
 * placeholder prices in config/club-plans.php have been filled in.
 */
#[Layout('components.layouts.public', ['title' => 'Club subscription'])]
class ClubPlanCheckout extends Component
{
    public Organisation $organisation;

    public string $selected = 'monthly';

    public function mount(Organisation $organisation): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless(config('club-plans.enabled'), 404);
        abort_unless($this->canSubscribe($user, $organisation), 403);

        $this->organisation = $organisation;

        // Fall back to monthly if annual is unpriced. The selection
        // starts on monthly so there is no state to roll back.
        if (! $this->cycleAvailable('annual')) {
            $this->selected = 'monthly';
        }
    }

    public function pick(string $cycle): void
    {
        if (! in_array($cycle, ['annual', 'monthly'], true)) {
            return;
        }

        if (! $this->cycleAvailable($cycle)) {
            return;
        }

        $this->selected = $cycle;
    }

    public function checkout(PaystackClient $paystack): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! config('club-plans.enabled') || ! $this->pricesReady()) {
            return;
        }

        if ($this->organisation->isPaid() || ! $this->canSubscribe($user, $this->organisation)) {
            return;
        }

        if (! $this->cycleAvailable($this->selected)) {
            return;
        }

        $init = $paystack->initializeTransaction(
            email: (string) $user->email,
            amountCents: (int) config('club-plans.pricing.'.$this->selected.'.amount_cents'),
            planCode: (string) config('services.paystack.club_plan_codes.'.$this->selected),
            callbackUrl: route('paystack.callback'),
            metadata: [
                'purpose' => 'club_plan',
                'organisation_id' => $this->organisation->id,
                'cycle' => $this->selected,
                'user_id' => $user->id,
            ],
        );

        $this->redirect($init['authorization_url'], navigate: false);
    }

    public function cancel(PaystackClient $paystack): void
    {
        $user = auth()->user();
        $organisation = $this->organisation->fresh();

        if (! $user instanceof User || ! $organisation instanceof Organisation) {
            return;
        }

        if (! $this->canSubscribe($user, $organisation) || blank($organisation->paystack_subscription_code)) {
            return;
        }

        $subscription = $paystack->fetchSubscription((string) $organisation->paystack_subscription_code);
        $token = (string) ($subscription['email_token'] ?? '');

        if ($token === '') {
            return;
        }

        $paystack->disableSubscription((string) $organisation->paystack_subscription_code, $token);
        app(ClubSubscriptionApplier::class)->applyCancellation($organisation);
        $this->organisation = $organisation->fresh();
    }

    public function render(): View
    {
        return view('livewire.club-plan-checkout', [
            'pricing' => config('club-plans.pricing'),
            'ready' => $this->pricesReady(),
            'annualOffered' => $this->cycleAvailable('annual'),
        ]);
    }

    /**
     * True once at least one of the two cycles has a usable rand
     * price plus the matching Paystack plan code. Monthly on its own
     * is enough; annual is optional.
     */
    public function pricesReady(): bool
    {
        if (blank(config('services.paystack.secret_key'))) {
            return false;
        }

        return $this->cycleAvailable('annual')
            || $this->cycleAvailable('monthly');
    }

    public function cycleAvailable(string $cycle): bool
    {
        if (! in_array($cycle, ['annual', 'monthly'], true)) {
            return false;
        }

        $amount = config('club-plans.pricing.'.$cycle.'.amount_cents');
        $planCode = config('services.paystack.club_plan_codes.'.$cycle);

        return is_int($amount) && $amount >= 100 && filled($planCode);
    }

    private function canSubscribe(User $user, Organisation $organisation): bool
    {
        return $user->is_staff
            || $user->canManageClubMembers($organisation)
            || $user->canManageOrganisationEvents($organisation)
            || $user->administersOrganisation($organisation);
    }
}
