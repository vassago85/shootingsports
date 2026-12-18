<?php

use App\Enums\EnquiryType;
use App\Enums\ListingStatus;
use App\Enums\ProviderCategory;
use App\Mail\EnquiryReceivedMail;
use App\Models\Enquiry;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutVite();
});

it('renders every advertising product on the rate card', function () {
    // Bundle A: Enhanced supplier listing is gated until Industry has
    // real listings — seed past the threshold so the full rate card
    // still renders for this assertion.
    Provider::factory()->count(5)->create([
        'status' => ListingStatus::Published,
        'category' => ProviderCategory::Dealer,
    ]);
    Cache::flush();

    $response = $this->get(route('advertise'))->assertOk();

    foreach (config('advertising.products') as $product) {
        $response->assertSee($product['name'])
            ->assertDontSee($product['price_display']);
    }
});

it('hides the Enhanced supplier listing pitch when Suppliers is empty', function () {
    Provider::query()->delete();
    Cache::flush();

    $html = $this->get(route('advertise'))->assertOk()->getContent();

    expect($html)
        ->not->toContain('Enhanced supplier listing')
        ->toContain('Suppliers directory is still filling up')
        ->toContain(route('claim'));
});

it('renders the public commitments block', function () {
    $response = $this->get(route('advertise'))->assertOk();

    foreach (config('advertising.commitments') as $line) {
        $response->assertSee(e($line));
    }

    $response->assertSee('Advertising and optional Pro fund the free calendar and directory.')
        ->assertDontSee('advertising is our only revenue')
        ->assertDontSee('Newsletter mention');
});

it('does not publish advertising prices', function () {
    $html = $this->get(route('advertise'))->assertOk()->getContent();

    expect($html)->toContain('"@type":"Service"')
        ->and($html)->not->toContain('"@type":"Offer"')
        ->and($html)->not->toContain('"priceCurrency"')
        ->and($html)->not->toContain('Rate card');

    foreach (config('advertising.products') as $product) {
        expect($html)->not->toContain($product['price_display']);
    }
});

it('persists the selected product key into enquiries.context', function () {
    $response = $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'product' => 'division_sponsor',
        'name' => 'Jane Advertiser',
        'email' => 'jane@example.com',
        'body' => 'We would like to sponsor the precision rifle page.',
        'form_loaded_at' => time() - 10,
    ]);

    $response->assertRedirect(route('enquiries.thanks'));

    $enquiry = Enquiry::query()->latest('id')->first();
    expect($enquiry)->not->toBeNull()
        ->and($enquiry->type)->toBe(EnquiryType::Advertise)
        ->and($enquiry->context)->toBe(['product' => 'division_sponsor']);
});

it('stores the chosen term alongside the product on an advertise enquiry', function () {
    $response = $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'product' => 'division_sponsor',
        'term' => '12_for_10',
        'name' => 'Jane Advertiser',
        'email' => 'jane@example.com',
        'body' => 'We want the handgun main page for the year.',
        'form_loaded_at' => time() - 10,
    ]);

    $response->assertRedirect(route('enquiries.thanks'));

    $enquiry = Enquiry::query()->latest('id')->first();
    expect($enquiry->context)->toBe([
        'product' => 'division_sponsor',
        'term' => '12_for_10',
    ]);
});

it('rejects an unknown term on an advertise enquiry', function () {
    $response = $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'product' => 'division_sponsor',
        'term' => 'forever',
        'name' => 'Jane Advertiser',
        'email' => 'jane@example.com',
        'body' => 'Attempting an invalid term.',
        'form_loaded_at' => time() - 10,
    ]);

    $response->assertSessionHasErrors('term');
    expect(Enquiry::query()->count())->toBe(0);
});

it('rejects an advertise enquiry with an unknown product key', function () {
    $response = $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'product' => 'not_a_real_product',
        'name' => 'Bad Bot',
        'email' => 'bot@example.com',
        'body' => 'Attempting to smuggle an unknown product key.',
        'form_loaded_at' => time() - 10,
    ]);

    $response->assertSessionHasErrors('product');
    expect(Enquiry::query()->count())->toBe(0);
});

it('allows an advertise enquiry with no product (unsure sender)', function () {
    $response = $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'name' => 'Curious Advertiser',
        'email' => 'curious@example.com',
        'body' => 'Not sure yet, send me the options please.',
        'form_loaded_at' => time() - 10,
    ]);

    $response->assertRedirect(route('enquiries.thanks'));

    $enquiry = Enquiry::query()->latest('id')->first();
    expect($enquiry->context)->toBeNull();
});

it('records the authed user id on any enquiry submission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('enquiries.store'), [
        'type' => 'general',
        'name' => $user->name,
        'email' => $user->email,
        'body' => 'This is my message from a signed in shooter.',
        'form_loaded_at' => time() - 10,
    ])->assertRedirect(route('enquiries.thanks'));

    $enquiry = Enquiry::query()->latest('id')->first();
    expect($enquiry->user_id)->toBe($user->id);
});

it('emails staff when a guest sends an advertise enquiry', function () {
    Mail::fake();

    $staff = User::factory()->staff()->create();

    $this->post(route('enquiries.store'), [
        'type' => 'advertise',
        'product' => 'featured',
        'name' => 'Guest Advertiser',
        'email' => 'guest@example.test',
        'body' => 'Please send the advertising options.',
        'company_website' => '',
        'form_loaded_at' => time() - 10,
    ])->assertRedirect(route('enquiries.thanks'));

    expect(Enquiry::query()->where('type', EnquiryType::Advertise)->count())->toBe(1);

    Mail::assertQueued(EnquiryReceivedMail::class, function (EnquiryReceivedMail $mail) use ($staff): bool {
        return $mail->hasTo($staff->email);
    });
});
