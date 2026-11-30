<?php

use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\OrganisationType;
use App\Enums\Province;
use App\Mail\EnquiryForwardedMail;
use App\Mail\EnquiryReceivedMail;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Database\Seeders\DisciplineSeeder;
use Database\Seeders\NgGemeenteDelmasSeeder;
use Illuminate\Support\Facades\Mail;

it('seeds the NG Delmas Gongskiet from the 2027 poster', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(NgGemeenteDelmasSeeder::class);

    $host = Organisation::query()->where('slug', 'ng-gemeente-delmas')->first();

    expect($host)->not->toBeNull()
        ->and($host->type)->toBe(OrganisationType::Club);

    $event = Event::query()->where('slug', 'ng-delmas-gongskiet-2027')->first();

    expect($event)->not->toBeNull()
        ->and($event->title)->toBe('NG Gemeente Delmas Gongskiet')
        ->and($event->starts_at->toDateString())->toBe('2027-01-30')
        ->and($event->status)->toBe(EventStatus::Full)
        ->and($event->level)->toBe(EventLevel::Club)
        ->and($event->capacity)->toBe(60)
        ->and($event->entries_taken)->toBe(60)
        ->and($event->entry_fee_cents)->toBe(75000)
        ->and($event->banner_path)->toBe('event-banners/ng-delmas-gongskiet-2027.png')
        ->and($event->entry_url)->toContain('/media/event-entry-forms/ng-delmas-gongskiet-2027-entry-form.png')
        ->and($event->venue?->name)->toBe('Plaas Witklipbank')
        ->and($event->venue?->town)->toBe('Delmas')
        ->and($event->venue?->province)->toBe(Province::Mpumalanga)
        ->and($event->hostOrganisation?->email)->toBe('william@gunshopdelmas.co.za')
        ->and($event->contact_email)->toBe('william@gunshopdelmas.co.za')
        ->and($event->organiserEmail())->toBe('william@gunshopdelmas.co.za')
        ->and($event->disciplines->pluck('slug')->all())->toBe(['gong-shooting']);

    $this->get(route('events.show', 'ng-delmas-gongskiet-2027'))
        ->assertOk()
        ->assertSee('/media/event-banners/ng-delmas-gongskiet-2027.png', false)
        ->assertSee('Plaas Witklipbank')
        ->assertSee('william@gunshopdelmas.co.za')
        ->assertSee('Entries are closed — this match is full')
        ->assertDontSee('Enter here');
});

it('forwards a Delmas gongskiet enquiry to the organiser', function () {
    $this->seed(DisciplineSeeder::class);
    $this->seed(NgGemeenteDelmasSeeder::class);

    Mail::fake();

    User::factory()->staff()->create(['email' => 'staff@shootingsports.test']);

    $event = Event::query()->where('slug', 'ng-delmas-gongskiet-2027')->firstOrFail();

    $this->post(route('enquiries.store'), [
        'name' => 'Awie Coetzee',
        'email' => 'pmsolution@vodamail.co.za',
        'phone' => '0845225007',
        'subject' => 'NG Gemeente Delmas Gongskiet Inskrywing',
        'body' => 'Please send the application form for this event to my email or cell number.',
        'type' => 'listing',
        'about_type' => 'event',
        'about_id' => $event->id,
        'company_website' => '',
        'form_loaded_at' => time() - 10,
    ])->assertRedirect(route('enquiries.thanks'));

    Mail::assertQueued(EnquiryForwardedMail::class, fn (EnquiryForwardedMail $mail): bool => $mail->hasTo('william@gunshopdelmas.co.za'));
    Mail::assertQueued(EnquiryReceivedMail::class, fn (EnquiryReceivedMail $mail): bool => $mail->hasTo('staff@shootingsports.test'));
});
