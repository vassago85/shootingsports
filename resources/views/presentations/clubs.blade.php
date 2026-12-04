@extends('presentations.layout')

@section('title', 'ShootingSports — for clubs')

@section('slides')
  <section class="slide slide--forest is-active" data-notes="Open with who you are, not the product list. ShootingSports is an independent register. Every club is listed on the same terms. You are not selling firearms and you are not a federation.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For clubs</p>
      <div class="title-block">
        <h1>Your club on the national calendar</h1>
      </div>
      <p class="lede">One register for South African shooting sport. Your page, your matches, and a desk when you want to run members from it.</p>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  <section class="slide" data-notes="Stress neutral. Clubs worry this is one federation’s system. It is not. Rifle, handgun, shotgun and airgun, every province, same listing terms, free of charge. We do not sell or transfer firearms.">
    <div class="top">
      <p class="eyebrow">What it is</p>
      <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-on-light.png" alt="">
    </div>
    <h2>An independent register. Not a federation.</h2>
    <div class="grid grid-2">
      <p class="lede" style="margin-top:8px">ShootingSports brings disciplines, clubs, ranges and matches into one national calendar and directory. Every club and federation is listed on the same terms.</p>
      <div class="facts">
        <div class="fact"><span>Sports</span><p>Rifle, handgun, shotgun and airgun.</p></div>
        <div class="fact"><span>Cover</span><p>Clubs, ranges and matches from every province.</p></div>
        <div class="fact"><span>Limit</span><p>Not a dealer. No sales or transfers of firearms.</p></div>
      </div>
    </div>
  </section>

  <section class="slide" data-notes="This is the offer that needs no subscription. Public page, matches on the calendar, and a link out to whatever entry system they already use. New listings stay private until staff publish them. Do not promise the embed here. That is on the subscription.">
    <p class="eyebrow">No subscription</p>
    <h2>Already free for every club</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>Your page</h3>
        <p>A public club page on the directory, on the same terms as every other club.</p>
      </article>
      <article class="card">
        <h3>Your matches</h3>
        <p>Upload events onto the national calendar, the map, and the sport pages.</p>
      </article>
      <article class="card">
        <h3>Your entries</h3>
        <p>Keep the link to the entry system you already use. That link stays free.</p>
      </article>
      <article class="card">
        <h3>A feed</h3>
        <p>An iCal feed for the club, so shooters can subscribe from their own calendar.</p>
      </article>
    </div>
  </section>

  <section class="slide" data-notes="Talk from the shooter’s side. They find the club by sport and province, follow it, and open the match. Applications and invoice payment only exist once the club is on the subscription. Save those for the desk slides.">
    <p class="eyebrow">For your members</p>
    <h2>Shooters already look here</h2>
    <div class="grid cards-4">
      <article class="card">
        <span class="num">01</span>
        <h3>Find the match</h3>
        <p>By discipline, by province, on the month calendar, and on the map.</p>
      </article>
      <article class="card">
        <span class="num">02</span>
        <h3>Find the club</h3>
        <p>Your page sits with the ranges and the upcoming matches you have listed.</p>
      </article>
      <article class="card">
        <span class="num">03</span>
        <h3>Follow you</h3>
        <p>A signed-in shooter can follow the club and keep it on their own list.</p>
      </article>
      <article class="card">
        <span class="num">04</span>
        <h3>Trust the date</h3>
        <p>You edit the match. Shooters can report a wrong date, province or venue.</p>
      </article>
    </div>
  </section>

  @include('presentations.partials.looks')

  <section class="slide" data-notes="Turn the corner to the paid desk. Name the six tools and stop. The next slides unpack members, money, and the price. Do not quote a club count.">
    <p class="eyebrow">Club subscription</p>
    <h2>A desk for the work after the calendar</h2>
    <div class="grid cards-6">
      <article class="card"><h3>Members</h3><p>The register, applications, and renewals.</p></article>
      <article class="card"><h3>Invoices</h3><p>Fees, issued invoices, and what is still open.</p></article>
      <article class="card"><h3>Guest days</h3><p>Visitors recorded separately from members.</p></article>
      <article class="card"><h3>Reports</h3><p>Membership figures, with a CSV export.</p></article>
      <article class="card"><h3>On-site entries</h3><p>Take match entries on the platform.</p></article>
      <article class="card"><h3>Embed</h3><p>Your club calendar on your own website.</p></article>
    </div>
  </section>

  <section class="slide" data-notes="Each card is a step. Register is the list. Fees are set per category. Reminders run themselves on a schedule. The last card is the whole point: the member answers the email with Renew or Resign, no secretary round-trip. Do not promise card-on-file auto-charge. We do not do that.">
    <p class="eyebrow">Members and money</p>
    <h2>Members, fees and renewals that run themselves</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>The register</h3>
        <p>Import your current members, add paper ones, and accept new applications from the club page. Status, category and expiry on every row.</p>
      </article>
      <article class="card">
        <h3>Fees per category</h3>
        <p>Senior, junior, pensioner, family, life, honorary. Set the price once; each invoice snapshots the amount so a later change does not rewrite history.</p>
      </article>
      <article class="card">
        <h3>Reminders on a clock</h3>
        <p>The scheduler emails every member 30, 14 and 7 days before their expiry. One email per threshold per cycle, resets when they renew. You do nothing.</p>
      </article>
      <article class="card">
        <h3>Renew or resign, from the email</h3>
        <p>The reminder has two buttons. <strong>Renew &amp; pay</strong> takes them to Paystack and settles straight to your bank. <strong>Not this year</strong> marks them Resigned and voids the invoice. The secretary sees the change either way.</p>
      </article>
    </div>
  </section>

  <section class="slide" data-notes="This is the yearly cycle in three beats. Issue the batch once. The scheduler does the three reminder emails. The member clicks Renew and pays, OR resigns. If they pay, the invoice is marked Paid and the member row renews itself. If they resign, the invoice is voided and the status change is audited.">
    <p class="eyebrow">The annual cycle</p>
    <h2>One click to issue. Then it runs.</h2>
    <ol class="steps">
      <li class="step">
        <span class="num">01</span>
        <h3>Issue the batch</h3>
        <p>One Desk action. Every billable member gets an Issued invoice at their category fee, for the period you set.</p>
      </li>
      <li class="step">
        <span class="num">02</span>
        <h3>T-30 / T-14 / T-7</h3>
        <p>The daily scheduler sends the three reminders. Each threshold fires once per cycle. You do not babysit a mail-merge.</p>
      </li>
      <li class="step">
        <span class="num">03</span>
        <h3>The member picks</h3>
        <p>Renew &amp; pay: Paystack settles to your subaccount, the member is renewed automatically. Not this year: the invoice is voided, the status change is audited.</p>
      </li>
    </ol>
  </section>

  <section class="slide" data-notes="Three live Desk screens, not mock-ups. The register is where the secretary spends her time. Invoices has one button at the top-right — Issue annual batch — which creates every invoice in one shot. Reports is the summary the committee reads at the AGM. If they ask about the empty tabs in the sidebar, those are other clubs the account also runs.">
    <p class="eyebrow">Inside the desk</p>
    <h2>This is the desk, not a mock-up.</h2>
    <div class="shots">
      <figure>
        <img src="/presentations/desk-members.png" alt="The members register in the Desk, showing status and category badges on every row">
        <figcaption>The register</figcaption>
      </figure>
      <figure>
        <img src="/presentations/desk-invoices.png" alt="The invoices list in the Desk, with the Issue annual batch button in the header">
        <figcaption>Issue the batch</figcaption>
      </figure>
      <figure>
        <img src="/presentations/desk-reports.png" alt="The membership reports page, with tiles for revenue, open invoices, renewals due and active members, and breakdowns by status and category">
        <figcaption>What the committee reads</figcaption>
      </figure>
    </div>
  </section>

  <section class="slide" data-notes="The free path is still a link to their own entry form. The subscription adds entries taken on ShootingSports, including on the day. The embed switches off if the subscription lapses.">
    <p class="eyebrow">Matches and your site</p>
    <h2>Your calendar, on your site</h2>
    <div class="grid grid-3">
      <article class="card">
        <h3>Keep your form</h3>
        <p>A link out to the entry system you already run stays on the free listing.</p>
      </article>
      <article class="card">
        <h3>Or take entries here</h3>
        <p>On the subscription, the match can take entries on the platform, including on the day.</p>
      </article>
      <article class="card">
        <h3>Embed</h3>
        <p>Drop the club calendar into your own website. It stays up while the subscription is current.</p>
      </article>
    </div>
  </section>

  <section class="slide slide--forest" data-notes="R500 a month is the price in the product. Annual is not sold. Cancel any time. Repeat what stays free so a small club does not hear this as a paywall on being listed.">
    <p class="eyebrow">Price</p>
    <h2>R500 a month. The listing stays free.</h2>
    <div class="price"><b>R500</b><span>per month. Cancel any time.</span></div>
    <ul class="includes">
      <li>Members</li>
      <li>Invoices</li>
      <li>Guest days</li>
      <li>Reports</li>
      <li>On-site entries</li>
      <li>Calendar embed</li>
    </ul>
    <p class="fine">Uploading matches, the public club page, and a link to your own entry system do not need this subscription. One match, without the club desk, is <a href="{{ route('presentations.organisers') }}">R1 000 once</a>.</p>
  </section>

  <section class="slide" data-notes="Walk the three steps from the live claim page. Register is instant. A claim waits for staff approval before they can manage the club. A new listing stays private until it is published. One account can hold several clubs.">
    <p class="eyebrow">Start</p>
    <h2>Three steps</h2>
    <ol class="steps">
      <li class="step">
        <span class="num">01</span>
        <h3>Register</h3>
        <p>Create an account. Free. No approval needed just to sign up.</p>
      </li>
      <li class="step">
        <span class="num">02</span>
        <h3>Claim</h3>
        <p>Claim the club from its public page, or create it from the desk. A claim is approved before you can manage it. A new listing stays private until it is published.</p>
      </li>
      <li class="step">
        <span class="num">03</span>
        <h3>Add matches</h3>
        <p>Put your events under the club. One account can run several clubs.</p>
      </li>
    </ol>
  </section>

  @include('presentations.partials.settlement', ['audience' => 'clubs'])

  <section class="slide slide--forest" data-notes="Stop on the ask. Claim the listing and put the next match up. The subscription is the later conversation. If they only run one match, send them to the other deck.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Next</p>
      <h1>Claim the club. List the next match.</h1>
      <p class="lede">The page and the calendar are free. Add the desk when you want members, invoices and the embed.</p>
    </div>
    <div class="pair">
      <a href="{{ route('claim') }}">shootingsports.co.za/claim</a>
      <a href="{{ route('contact') }}">shootingsports.co.za/contact</a>
      <a href="{{ route('presentations.organisers') }}">One match instead</a>
    </div>
  </section>
@endsection
