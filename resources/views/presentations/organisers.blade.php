@extends('presentations.layout')

@section('title', 'ShootingSports for match organisers')
@section('description', 'Publish, promote and run a single shooting event on ShootingSports. Free listing; once-off event unlock for integrated paid entries.')

@section('slides')

  {{-- 1. Hero. ----------------------------------------------- --}}
  <section class="slide slide--forest is-active" data-notes="This deck is for someone running a single match, not a club secretary. Listing is free. The once-off is only for taking entries on the platform. Do not open with the price.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For match organisers</p>
      <div class="title-block">
        <h1>Your event.<br>One platform.</h1>
      </div>
      <p class="lede">Publish, promote and manage your shooting event without committing to a monthly subscription.</p>
      <div class="price">
        <b>R{{ \App\Support\PresentationPricing::eventUnlockRand() }}</b>
        <span>once-off per event. Free listing. 0% transaction commission. Direct payouts.</span>
      </div>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  {{-- 2. Reach. ---------------------------------------------- --}}
  <section class="slide" data-notes="Your event deserves an audience. ShootingSports already connects shooters with competitions across SA. This slide is the discovery argument — calendar, This Weekend, digest, saved events, Pro alerts. Qualify: not every notification goes to every shooter.">
    <p class="eyebrow">Discovery</p>
    <h2>Reach the right shooters.</h2>
    <p class="lede">ShootingSports connects your event with shooters looking for competitions across South Africa.</p>
    <div class="grid cards-6">
      <article class="card"><h3>National calendar</h3><p>Filtered by sport, province, month. Your event sits alongside every other.</p></article>
      <article class="card"><h3>Site-wide search</h3><p>Shooters searching a town, a sport or a club name land on your listing.</p></article>
      <article class="card"><h3>This Weekend</h3><p>A personalised view of what a shooter can get to on Saturday or Sunday.</p></article>
      <article class="card"><h3>Follow &amp; save</h3><p>Shooters follow the club or save the match; both deliver change alerts.</p></article>
      <article class="card"><h3>Weekly digest</h3><p>A Monday email covering the coming week for every club and sport a shooter follows.</p></article>
      <article class="card"><h3>Pro alerts</h3><p>Pro followers of the host club get a push when a new event is published and when entries open.</p></article>
    </div>
  </section>

  {{-- 3. Free listing. --------------------------------------- --}}
  <section class="slide" data-notes="Free means the public match page, the calendar placement, and a link to whatever entry form they already use. Do not promise Paystack entries or on-site registration on this slide — those are what the once-off unlocks.">
    <p class="eyebrow">A free listing</p>
    <h2>Getting your event noticed costs nothing.</h2>
    <p class="lede">Already have an entry system? Keep using it. You can publish your event on ShootingSports without changing your existing registration or payment process.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="map-pin" /><h3>The match page</h3><p>A public page for this event, with date, venue, sport and divisions.</p></article>
      <article class="card"><x-ss-icon name="calendar-check" /><h3>The calendar</h3><p>Automatic placement on the national calendar, the map and the sport pages.</p></article>
      <article class="card"><x-ss-icon name="arrow-right" /><h3>Your own form</h3><p>Keep the link to whatever entry system you already use. That link stays free.</p></article>
      <article class="card"><x-ss-icon name="envelope" /><h3>An iCal feed</h3><p>Shooters can subscribe to this match from their own calendar.</p></article>
    </div>
    <p class="fine">A public event listing is free. There is no requirement to pay simply to appear on the calendar.</p>
  </section>

  {{-- 3b. What a shooter actually sees on the site today. --- --}}
  @include('presentations.partials.looks')

  {{-- 4. Event unlock pitch. --------------------------------- --}}
  <section class="slide" data-notes="This is the pitch for the once-off. Name what R1 000 actually opens, no more. Paystack entries, on-site registration, DeadCenter for supported disciplines, direct settlements. Shooter entry fees are separate.">
    <p class="eyebrow">The once-off event unlock</p>
    <h2>Unlock more when you need it.</h2>
    <p class="lede">Switch on integrated event management for a single event — without taking a club subscription.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="credit-card" /><h3>Paystack entries</h3><p>Shooters register and pay through the match page. Entry fees settle directly to you.</p></article>
      <article class="card"><x-ss-icon name="clipboard-check" /><h3>On the day</h3><p>On-site registration for walk-ups, without a monthly plan.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>Team entries</h3><p>Open team entries for this match when you want them.</p></article>
      <article class="card"><x-ss-icon name="trophy" /><h3>Offline scoring</h3><p>DeadCenter offline scoring for supported event formats, syncing when you reconnect.</p></article>
    </div>
    <div class="price">
      <b>R{{ \App\Support\PresentationPricing::eventUnlockRand() }}</b>
      <span>once per event. No subscription. 0% transaction commission.</span>
    </div>
  </section>

  {{-- 5. Entry journey. -------------------------------------- --}}
  <section class="slide" data-notes="Follow the shooter from discovery to registration. The point is that the path is short and the organiser gets a clean participant list at the end of it — no DMs, no email threads.">
    <p class="eyebrow">The entry journey</p>
    <h2>Turn interest into entries.</h2>
    <p class="lede">Give shooters a clear path from discovering your event to completing their registration.</p>
    <ol class="steps steps-5">
      <li class="step"><span class="num">01</span><h3>Discover</h3><p>On the calendar, on the map, through a club or sport page.</p></li>
      <li class="step"><span class="num">02</span><h3>Open the match</h3><p>Public page: date, venue, divisions, fees.</p></li>
      <li class="step"><span class="num">03</span><h3>Register</h3><p>Sign in, pick a division, submit the entry.</p></li>
      <li class="step"><span class="num">04</span><h3>Pay</h3><p>Paystack settles directly to the organiser's bank account.</p></li>
      <li class="step"><span class="num">05</span><h3>Confirmation</h3><p>Shooter receives a receipt; organiser sees them in the entries list.</p></li>
    </ol>
  </section>

  {{-- 6. Entries management. --------------------------------- --}}
  <section class="slide" data-notes="This is the organiser's Desk view of a single event's entries. Participant information, payment status, on-site adds, attendance confirmation, full-match flag. Lean on the real screenshot.">
    <p class="eyebrow">Stay in control</p>
    <h2>Know who is coming before match day.</h2>
    <p class="lede">Manage your participants through the organiser's Desk — one list, searchable, with every status in view.</p>
    <div class="grid cards-6">
      <article class="card"><x-ss-icon name="users" /><h3>Participants</h3><p>Name, division, email and payment status on every row.</p></article>
      <article class="card"><x-ss-icon name="cursor-arrow-ripple" /><h3>On-site adds</h3><p>Register walk-ups from the same list on the day.</p></article>
      <article class="card"><x-ss-icon name="credit-card" /><h3>Payment status</h3><p>Paid, Pending, or Pay the club — nothing is hidden from the organiser.</p></article>
      <article class="card"><x-ss-icon name="check-circle" /><h3>Attendance</h3><p>Confirm a shooter attended with one click.</p></article>
      <article class="card"><x-ss-icon name="clipboard-check" /><h3>Bulk confirm</h3><p>Select a whole squad and confirm attendance in one action.</p></article>
      <article class="card"><x-ss-icon name="shield-check" /><h3>Capacity</h3><p>Mark the match full and the Enter button suppresses on the public page.</p></article>
    </div>
  </section>

  {{-- 7. Match day. ------------------------------------------ --}}
  <section class="slide" data-notes="Match day is when the admin needs to disappear. On-site registration, attendance in one click, DeadCenter for supported disciplines. Do not imply every sport is covered by DeadCenter — qualify.">
    <p class="eyebrow">Match day</p>
    <h2>Spend match day running the event.</h2>
    <p class="lede">Keep registrations, participant information and match-day administration connected.</p>
    <div class="grid cards-4">
      <article class="card"><h3>On-site entries</h3><p>Register walk-ups from the Desk without a monthly subscription.</p></article>
      <article class="card"><h3>One list</h3><p>Entries from online registration and on-site walk-ups appear together.</p></article>
      <article class="card"><h3>Attendance</h3><p>Confirm who turned up, individually or in bulk.</p></article>
      <article class="card"><h3>Offline scoring</h3><p>DeadCenter runs without a signal, syncing when you reconnect — for supported formats.</p></article>
    </div>
    <p class="fine">DeadCenter integration covers the disciplines it formally supports. Verify the supported scoring formats before publicising this on a specific event.</p>
  </section>

  {{-- 8. Finish the event properly. -------------------------- --}}
  <section class="slide" data-notes="Upload results, confirm attendance, log entries land on each matched shooter's /me/log. The event does not end with the last shot — the record it leaves behind is what shooters value.">
    <p class="eyebrow">Finish the event properly</p>
    <h2>The event doesn't end with the last shot.</h2>
    <p class="lede">Upload your results and confirm attendance so participants retain an accurate record of their involvement.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="receipt" /><h3>Results CSV</h3><p>Download the template, drag your sheet onto the Results tab in the Desk.</p></article>
      <article class="card"><x-ss-icon name="check-circle" /><h3>Director-confirmed</h3><p>Every matched shooter lands on their /me/log with your confirmation stamped on it.</p></article>
      <article class="card"><x-ss-icon name="clipboard-check" /><h3>Attendance without a score</h3><p>Shooters who did not finish on the sheet can still be ticked attended.</p></article>
      <article class="card"><x-ss-icon name="trophy" /><h3>Idempotent</h3><p>Re-upload the sheet to correct a row; no duplicates, no orphaned logs.</p></article>
    </div>
  </section>

  {{-- 9. Payments + settlement. ------------------------------ --}}
  @include('presentations.partials.settlement', ['audience' => 'organisers'])

  {{-- 10. Per-participant pricing table. --------------------- --}}
  <section class="slide slide--forest" data-notes="The once-off becomes smaller per participant as the event grows. R1 000 across 100 shooters is R10 per head. Then open the calculator for custom numbers. Paystack is additional.">
    <p class="eyebrow">Per-participant cost</p>
    <h2>One event. One fee.</h2>
    <div class="price">
      <b>R{{ \App\Support\PresentationPricing::eventUnlockRand() }}</b>
      <span>once per event. No subscription. 0% transaction commission.</span>
    </div>
    <table class="cost-table" style="color:#fff">
      <thead><tr><th style="color:var(--control)">Participants</th><th style="color:var(--control)">Unlock cost per participant</th></tr></thead>
      <tbody>
        <tr><td>25 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(25)) }}</td></tr>
        <tr><td>50 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(50)) }}</td></tr>
        <tr><td>100 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(100)) }}</td></tr>
        <tr><td>150 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(150)) }}</td></tr>
        <tr><td>200 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(200)) }}</td></tr>
        <tr><td>300 participants</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::eventUnlockPerParticipant(300)) }}</td></tr>
      </tbody>
    </table>
    <p class="fine" style="color:var(--control)">Paystack processing is additional: 2.9% + R1 per transaction, excluding VAT. Remaining revenue is not profit — it excludes your event's other expenses.</p>
  </section>

  {{-- 11. Worked example + calculator. ----------------------- --}}
  <section class="slide" data-notes="This is the worked example from the brief. 100 participants, R650 entry. Unlock is R1 000, Paystack is R1 985, total is R2 985 — about 4.59% of entry revenue. Adjust live on the calculator.">
    <p class="eyebrow">A worked example</p>
    <h2>See what it costs your event.</h2>
    <p class="lede">Know your costs before entries open. Adjust participant numbers and entry fees below; the ShootingSports fee stays flat while Paystack scales with revenue.</p>
    @include('presentations.partials.calculator-event')
  </section>

  {{-- 12. Comparison matrix. --------------------------------- --}}
  <section class="slide slide--scroll" data-notes="This is the full comparison between Free listing, Event unlock and Club subscription. Walk the rows that matter for the audience in the room — do not read every line. Entitlements are pulled from config, not invented.">
    <p class="eyebrow">Choose what works</p>
    <h2>From a single event to an entire club.</h2>
    <p class="lede">Start where you are. Upgrade when you need more. The three tiers share the same free listing and same 0% ShootingSports commission.</p>
    @include('presentations.partials.comparison')
  </section>

  {{-- 13. Closing CTA. --------------------------------------- --}}
  <section class="slide slide--forest" data-notes="Close on the ask. Publish the event this week. The once-off is only if they want entries taken on the platform. Point clubs to the club deck.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Get started</p>
      <h1>Your next event starts here.</h1>
      <p class="lede">Start with a free listing. Unlock integrated event management when you need it.</p>
      <ul class="includes">
        <li>Publish for free on the national calendar</li>
        <li>Unlock integrated entries for R{{ \App\Support\PresentationPricing::eventUnlockRand() }} per event</li>
        <li>0% ShootingSports transaction commission</li>
        <li>Direct Paystack settlement to your bank</li>
      </ul>
    </div>
    <div class="pair">
      <a href="{{ route('events.submit') }}">Publish your event → shootingsports.co.za/events/submit</a>
      <a href="{{ route('contact') }}">Request a demonstration</a>
      <a href="{{ route('presentations.clubs') }}">Looking for ongoing club management?</a>
    </div>
  </section>

@endsection
