@extends('presentations.layout')

@section('title', 'ShootingSports — for one match')

@section('slides')
  <section class="slide slide--forest is-active" data-notes="This deck is for someone running a single match, not a club secretary. Listing is free. The once-off is only for taking entries on the platform. Do not open with the price.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For one match</p>
      <div class="title-block">
        <h1>One match on the national calendar</h1>
      </div>
      <p class="lede">List the event for free. Pay once if you want shooters to enter on ShootingSports, including on the day.</p>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  <section class="slide" data-notes="They still need a host club. A match with no club cannot take the once-off. You are not asking them to subscribe monthly.">
    <div class="top">
      <p class="eyebrow">Who it is for</p>
      <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-on-light.png" alt="">
    </div>
    <h2>A match director. Not a monthly plan.</h2>
    <div class="grid grid-2">
      <p class="lede" style="margin-top:8px">You run one event for a host club. The match goes on the same national calendar as every other club. You do not have to take the club subscription to be listed.</p>
      <div class="facts">
        <div class="fact"><span>Host</span><p>The match sits on a club you can manage.</p></div>
        <div class="fact"><span>Listed</span><p>Same calendar, map and sport pages as everyone else.</p></div>
        <div class="fact"><span>Limit</span><p>Not a dealer. No sales or transfers of firearms.</p></div>
      </div>
    </div>
  </section>

  <section class="slide" data-notes="Free means the public match page, the calendar, and a link to whatever entry form they already use. Do not promise Paystack or on-site registration on this slide.">
    <p class="eyebrow">No fee</p>
    <h2>Already free for the match</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>The match page</h3>
        <p>A public page for this event, with the date, the venue and how to enter.</p>
      </article>
      <article class="card">
        <h3>The calendar</h3>
        <p>The match shows on the national calendar, the map, and the sport pages.</p>
      </article>
      <article class="card">
        <h3>Your own form</h3>
        <p>Keep the link to the entry system you already use. That link stays free.</p>
      </article>
      <article class="card">
        <h3>A feed</h3>
        <p>An iCal feed for this match, so shooters can add it to their own calendar.</p>
      </article>
    </div>
  </section>

  @include('presentations.partials.looks')

  <section class="slide" data-notes="Name the four things the once-off actually opens. Team entries only if they turn them on for the match. Shooter entry fees are a separate charge. DeadCenter offline scoring is included for match day.">
    <p class="eyebrow">Once-off fee</p>
    <h2>What R1 000 opens for this event</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>Paystack entries</h3>
        <p>Shooters enter this match on the platform. Their entry fees are a separate charge.</p>
      </article>
      <article class="card">
        <h3>On the day</h3>
        <p>On-site registration for this match, without a club subscription.</p>
      </article>
      <article class="card">
        <h3>Teams</h3>
        <p>Team entries for this match, when you open them.</p>
      </article>
      <article class="card">
        <h3>Match day</h3>
        <p>DeadCenter offline scoring is included for the day.</p>
      </article>
    </div>
  </section>

  <section class="slide slide--forest" data-notes="R1 000 once is the configured price. It is one event, not a subscription. Say again that listing the match is free. If they run a club’s whole year, point them at R500 a month.">
    <p class="eyebrow">Price</p>
    <h2>R1 000 once. The listing stays free.</h2>
    <div class="price"><b>R1 000</b><span>once, for this event.</span></div>
    <ul class="includes">
      <li>Paystack entries</li>
      <li>On-site registration</li>
      <li>Team entries, when you open them</li>
      <li>DeadCenter on match day</li>
    </ul>
    <p class="fine">Listing the match, and a link to your own entry form, do not need this fee. A club that wants every match covered, plus members and invoices, is <a href="{{ route('presentations.clubs') }}">R500 a month</a>.</p>
  </section>

  <section class="slide" data-notes="Two prices, two jobs. Do not let a one-match host think they must subscribe, and do not let a club think the once-off replaces the member desk.">
    <p class="eyebrow">Which fee</p>
    <h2>One match, or the whole club</h2>
    <div class="grid grid-2">
      <article class="card">
        <span class="num">This event</span>
        <h3>R1 000 once</h3>
        <p>Paystack and on-site entries for this match, and DeadCenter on the day. Nothing renews.</p>
      </article>
      <article class="card">
        <span class="num">The club</span>
        <h3>R500 a month</h3>
        <p>On-site entries for every match, plus members, invoices, guest days, reports and the calendar embed. Cancel any time.</p>
      </article>
    </div>
  </section>

  <section class="slide" data-notes="The match must have a host club they can manage, or the once-off cannot be paid. Register is free. A claim waits for approval. A new listing stays private until staff publish it. The pay button lives on that match in the desk.">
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
        <h3>Add the match</h3>
        <p>Put it under a host club you manage. Claim that club first if it is not yours yet. A new listing stays private until it is published.</p>
      </li>
      <li class="step">
        <span class="num">03</span>
        <h3>Pay once</h3>
        <p>From that match on the desk, pay R1 000 when you want entries on the platform.</p>
      </li>
    </ol>
  </section>

  @include('presentations.partials.settlement', ['audience' => 'organisers'])

  <section class="slide slide--forest" data-notes="Stop on the ask. List the match this week. The once-off is only if they want entries taken here. If they run the club, hand them the club deck.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Next</p>
      <h1>List the match. Pay once if you want entries here.</h1>
      <p class="lede">The calendar listing is free. The once-off is only for taking entries on this event.</p>
    </div>
    <div class="pair">
      <a href="{{ route('claim') }}">shootingsports.co.za/claim</a>
      <a href="{{ route('contact') }}">shootingsports.co.za/contact</a>
      <a href="{{ route('presentations.clubs') }}">For the whole club</a>
    </div>
  </section>
@endsection
