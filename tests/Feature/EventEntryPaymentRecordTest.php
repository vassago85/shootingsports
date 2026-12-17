<?php

use App\Enums\EntryPaymentStatus;
use App\Enums\EntryStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaystackFeeBearer;
use App\Enums\VatTreatment;
use App\Models\Event;
use App\Models\EventEntry;
use App\Models\Organisation;
use App\Models\OrganisationPayoutAccount;
use App\Models\Payment;
use App\Models\User;
use App\Services\Entries\RecordEventEntryPayment;

beforeEach(function () {
    $this->withoutVite();
});

it('writes an auditable payment row with a zero platform cut and the organiser bearing the fee', function () {
    $club = Organisation::factory()->clubPlan()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
        'paystack_subaccount_code' => 'ACCT_audit',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $club->id,
        'entry_fee_cents' => 35000,
    ]);
    $shooter = User::factory()->create();

    $entry = EventEntry::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::PendingPayment,
        'payment_status' => EntryPaymentStatus::Pending,
        'amount_cents' => 35000,
        'payment_reference' => 'entry-audit-1',
    ]);

    app(RecordEventEntryPayment::class)->markPaid([
        'reference' => 'entry-audit-1',
        'status' => 'success',
        'amount' => 35000,
        'fees' => 525,
        'currency' => 'ZAR',
        'id' => 999001,
    ]);

    $payment = Payment::query()->where('reference', 'entry-audit-1')->first();

    expect($entry->fresh()->payment_status)->toBe(EntryPaymentStatus::Paid)
        ->and($payment)->not->toBeNull()
        ->and($payment->organisation_id)->toBe($club->id)
        ->and($payment->event_entry_id)->toBe($entry->id)
        ->and($payment->paystack_subaccount_code)->toBe('ACCT_audit')
        ->and($payment->gross_amount_cents)->toBe(35000)
        ->and($payment->platform_fee_cents)->toBe(0)
        ->and($payment->transaction_charge_cents)->toBe(0)
        ->and($payment->paystack_fee_cents)->toBe(525)
        ->and($payment->club_share_cents)->toBe(34475)
        ->and($payment->fee_bearer)->toBe(PaystackFeeBearer::Subaccount)
        ->and($payment->vat_treatment)->toBe(VatTreatment::Exempt)
        ->and($payment->status)->toBe(PaymentStatus::Paid);
});

it('records the ShootingSports transaction_charge from the verified metadata', function () {
    // Mirrors the NRL22 Match Director arrangement: R10 to the
    // platform comes off the gross before the subaccount is paid out,
    // and the auditable Payment row reflects that split.
    $nrl22 = Organisation::factory()->clubPlan()->create([
        'entry_platform_fee_cents' => 1000,
    ]);
    $matchDirector = Organisation::factory()->clubPlan()->create([
        'parent_id' => $nrl22->id,
    ]);
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $matchDirector->id,
        'paystack_subaccount_code' => 'ACCT_nrl22audit',
    ]);

    $event = Event::factory()->create([
        'host_organisation_id' => $matchDirector->id,
        'entry_fee_cents' => 30000,
    ]);
    $shooter = User::factory()->create();

    $entry = EventEntry::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::PendingPayment,
        'payment_status' => EntryPaymentStatus::Pending,
        'amount_cents' => 30000,
        'payment_reference' => 'entry-nrl22-1',
    ]);

    app(RecordEventEntryPayment::class)->markPaid([
        'reference' => 'entry-nrl22-1',
        'status' => 'success',
        'amount' => 30000,
        'fees' => 1116,
        'currency' => 'ZAR',
        'id' => 999010,
        'metadata' => ['platform_fee_cents' => 1000],
    ]);

    $payment = Payment::query()->where('reference', 'entry-nrl22-1')->first();

    expect($entry->fresh()->payment_status)->toBe(EntryPaymentStatus::Paid)
        ->and($payment->gross_amount_cents)->toBe(30000)
        ->and($payment->transaction_charge_cents)->toBe(1000)
        ->and($payment->paystack_fee_cents)->toBe(1116)
        ->and($payment->club_share_cents)->toBe(27884);
});

it('is idempotent across a webhook replay for the same reference', function () {
    $club = Organisation::factory()->clubPlan()->create();
    OrganisationPayoutAccount::factory()->active()->create([
        'organisation_id' => $club->id,
        'paystack_subaccount_code' => 'ACCT_replay',
    ]);

    $event = Event::factory()->create(['host_organisation_id' => $club->id]);
    $shooter = User::factory()->create();

    EventEntry::query()->create([
        'event_id' => $event->id,
        'user_id' => $shooter->id,
        'status' => EntryStatus::PendingPayment,
        'payment_status' => EntryPaymentStatus::Pending,
        'amount_cents' => 25000,
        'payment_reference' => 'entry-replay',
    ]);

    $payload = [
        'reference' => 'entry-replay',
        'status' => 'success',
        'amount' => 25000,
        'fees' => 375,
    ];

    app(RecordEventEntryPayment::class)->markPaid($payload);
    app(RecordEventEntryPayment::class)->markPaid($payload);

    expect(Payment::query()->where('reference', 'entry-replay')->count())->toBe(1);
});
