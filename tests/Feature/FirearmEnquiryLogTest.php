<?php

use App\Livewire\Settings\FirearmEnquiryLog;
use App\Mail\FirearmEnquiryReminder;
use App\Models\FirearmEnquiryUpdate;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/*
 * The firearm enquiry log is a Pro-only notepad with a built-in
 * reminder mail. There is no SAPS feed — these tests pin the
 * page behaviour, the Pro gate, and the reminder that goes out
 * every time an update is saved.
 */

beforeEach(function (): void {
    config()->set('coming-soon.enabled', false);
    Mail::fake();
});

it('saves a firearm enquiry update for a Pro shooter and queues the reminder', function () {
    $pro = User::factory()->pro()->create();

    Livewire::actingAs($pro)
        ->test(FirearmEnquiryLog::class)
        ->set('reference', 'DFO-2026-00123')
        ->set('status', 'in_progress')
        ->set('body', 'Spoke to Sgt. Nkosi — paperwork is with the station commander.')
        ->call('save')
        ->assertHasNoErrors();

    $update = FirearmEnquiryUpdate::query()->first();

    expect($update)->not->toBeNull()
        ->and($update->user_id)->toBe($pro->id)
        ->and($update->created_by)->toBe($pro->id)
        ->and($update->reference)->toBe('DFO-2026-00123')
        ->and($update->status)->toBe('in_progress');

    Mail::assertQueued(FirearmEnquiryReminder::class, 1);
    Mail::assertQueued(FirearmEnquiryReminder::class, fn (FirearmEnquiryReminder $mail): bool => $mail->hasTo($pro->email));
});

it('does not save for a Free shooter and does not queue a reminder', function () {
    $free = User::factory()->create();

    Livewire::actingAs($free)
        ->test(FirearmEnquiryLog::class)
        ->set('status', 'new')
        ->set('body', 'Trying anyway.')
        ->call('save');

    expect(FirearmEnquiryUpdate::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rejects an empty body with a validation error', function () {
    $pro = User::factory()->pro()->create();

    Livewire::actingAs($pro)
        ->test(FirearmEnquiryLog::class)
        ->set('status', 'new')
        ->set('body', '')
        ->call('save')
        ->assertHasErrors(['body' => 'required']);

    expect(FirearmEnquiryUpdate::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rejects an unknown status code', function () {
    $pro = User::factory()->pro()->create();

    Livewire::actingAs($pro)
        ->test(FirearmEnquiryLog::class)
        ->set('status', 'invalid_status')
        ->set('body', 'Picked a bad status.')
        ->call('save')
        ->assertHasErrors('status');

    expect(FirearmEnquiryUpdate::query()->count())->toBe(0);
});

it('serves the /me/firearm-enquiries page to an authenticated user', function () {
    $pro = User::factory()->pro()->create();

    $this->actingAs($pro)
        ->get(route('me.firearm-enquiries'))
        ->assertOk()
        ->assertSeeText('Firearm enquiry log');
});
