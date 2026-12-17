<?php

namespace App\Livewire;

use App\Enums\EntryCollection;
use App\Enums\EntryPaymentStatus;
use App\Enums\EntryStatus;
use App\Enums\EventStatus;
use App\Enums\PaystackFeeBearer;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\User;
use App\Services\Paystack\PaystackClient;
use Illuminate\Support\Str;
use Livewire\Component;

class EnterEvent extends Component
{
    public int $eventId;

    public string $division = '';

    public function mount(Event $event): void
    {
        $this->eventId = $event->id;
    }

    public function enter(PaystackClient $paystack): mixed
    {
        $user = auth()->user();
        $event = $this->event();

        if (! $user instanceof User) {
            return $this->redirect(route('login'), navigate: false);
        }

        if ($event->entriesClosed()) {
            $this->addError('division', 'Entries closed on '.$event->entries_close_at->timezone(config('app.timezone'))->format('j M Y, H:i').'. No late entries.');

            return null;
        }

        if (! $event->openForPlatformEntries()) {
            $this->addError('division', 'Entries are not open on this site for this event.');

            return null;
        }

        $existing = $event->entries()->where('user_id', $user->id)->first();

        if ($existing instanceof EventEntry && $existing->status === EntryStatus::Entered) {
            return null;
        }

        if ($event->isFull()) {
            $this->addError('division', 'This event is full.');

            return null;
        }

        if ($event->entry_collection === EntryCollection::Paystack) {
            return $this->startPayment($paystack, $event, $user, $existing);
        }

        EventEntry::query()->updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            [
                'status' => EntryStatus::Entered,
                'division' => $this->division !== '' ? $this->division : null,
                'payment_status' => EntryPaymentStatus::External,
                'amount_cents' => null,
                'payment_reference' => null,
                'paid_at' => null,
            ],
        );

        return null;
    }

    public function withdraw(): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        $this->event()->entries()
            ->where('user_id', $user->id)
            ->where('status', EntryStatus::Entered)
            ->update(['status' => EntryStatus::Withdrawn]);
    }

    public function render()
    {
        $event = $this->event();
        $user = auth()->user();
        $entry = $user instanceof User
            ? $event->entries()->where('user_id', $user->id)->first()
            : null;

        return view('livewire.enter-event', [
            'event' => $event,
            'entry' => $entry,
            'open' => $event->openForPlatformEntries(),
            'full' => $event->isFull() && ! ($entry instanceof EventEntry && $entry->status === EntryStatus::Entered),
        ]);
    }

    private function event(): Event
    {
        return Event::query()->findOrFail($this->eventId);
    }

    private function startPayment(PaystackClient $paystack, Event $event, User $user, ?EventEntry $existing): mixed
    {
        // Member rate applies when the shooter has an active ClubMember
        // on any club under the same federation as the host — the
        // NRL22 setup where Match Directors share one parent. Falls
        // back to entry_fee_cents for every public-deck match.
        $amount = $event->feeCentsForUser($user);

        if ($amount < 100 || blank(config('services.paystack.secret_key'))) {
            $this->addError('division', 'Online payment is not available for this event yet. Pay the club directly.');

            return null;
        }

        if ($event->status !== EventStatus::EntriesOpen) {
            $this->addError('division', 'Entries are not open.');

            return null;
        }

        // Match fees settle to the organiser, never the platform.
        // Fail closed if the host club has no approved Paystack
        // subaccount so no money lands in the platform account by
        // accident.
        $event->loadMissing(['hostOrganisation.payoutAccount', 'hostOrganisation.parent']);
        $organisation = $event->hostOrganisation;
        $payoutAccount = $organisation?->payoutAccount;
        $subaccountCode = $payoutAccount?->paystack_subaccount_code;

        if (! $organisation || ! $payoutAccount?->acceptsOnlinePayments() || blank($subaccountCode)) {
            $this->addError('division', 'The organiser has not finished setting up online payments. Pay the club directly or come back later.');

            return null;
        }

        // Per-organisation ShootingSports fee on each paid entry.
        // Zero for every public-deck club (the 0% commission promise);
        // NRL22's umbrella sets R10 and every Match Director under it
        // inherits that through the parent link. Clamp below the gross
        // so Paystack never rejects a transaction_charge >= amount.
        $platformFeeCents = $organisation->effectiveEntryPlatformFeeCents();

        if ($platformFeeCents >= $amount) {
            $platformFeeCents = 0;
        }

        $reference = 'entry-'.$event->id.'-'.$user->id.'-'.Str::lower(Str::random(8));

        EventEntry::query()->updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            [
                'status' => EntryStatus::PendingPayment,
                'division' => $this->division !== '' ? $this->division : ($existing?->division),
                'payment_status' => EntryPaymentStatus::Pending,
                'amount_cents' => $amount,
                'payment_reference' => $reference,
                'paid_at' => null,
            ],
        );

        // Paystack splits at source: the subaccount bears its own
        // processing fee, and ShootingSports' per-entry fee (zero
        // for a public-deck club, R10 for an NRL22 match) comes off
        // the top as the transaction_charge before the Match Director
        // is paid out.
        $init = $paystack->initializeSplitTransaction(
            email: $user->email,
            amountCents: $amount,
            subaccountCode: (string) $subaccountCode,
            transactionChargeCents: $platformFeeCents,
            bearer: PaystackFeeBearer::Subaccount->value,
            callbackUrl: route('paystack.callback'),
            reference: $reference,
            metadata: [
                'purpose' => 'event_entry',
                'event_id' => $event->id,
                'user_id' => $user->id,
                'organisation_id' => $organisation->id,
                'platform_fee_cents' => $platformFeeCents,
            ],
        );

        return redirect()->away($init['authorization_url']);
    }
}
