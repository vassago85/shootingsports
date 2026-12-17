@extends('presentations.layout')

@section('title', 'ShootingSports for the NRL22 owner')
@section('description', 'ShootingSports runs the NRL22 member desk and the match admin. 3% of each membership payment, R10 per paid match transaction, no monthly fee, no event unlock. Membership money settles to NRL22; match entries settle to each Match Director.')

@section('slides')

  {{--
      Owner-facing deck. The reader is the person who owns NRL22 — not
      the Match Directors. The throughline: ShootingSports runs the
      member desk and the match admin on NRL22's behalf, with two
      prices (3% per membership payment, R10 per paid match entry),
      all deducted at source by Paystack so NRL22 never sees an
      invoice from us.

      Sent as a link, not presented — the Speaker notes chrome button
      is hidden by the same scoped style as the Match Director deck.
  --}}
  <style>
    [data-ctrl="notes"] { display: none !important; }
  </style>

  @php
    $pricing = \App\Support\PresentationPricing::class;
    $illustrativeFee = $pricing::nrl22IllustrativeMembershipRand();
    $membershipSettle = $pricing::nrl22MembershipSettlement($illustrativeFee);
    $percentLabel = rtrim(rtrim(number_format($pricing::nrl22MembershipFeePercent(), 1), '0'), '.').'%';
  @endphp

  {{-- 1. Hero. ----------------------------------------------- --}}
  <section class="slide slide--forest is-active">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For the NRL22 owner</p>
      <div class="title-block">
        <h1>Your members.<br>Your money.<br>Our admin.</h1>
      </div>
      <p class="lede">ShootingSports runs the NRL22 member desk and the match admin on NRL22's behalf. Two prices, both deducted at source by Paystack, no monthly fee and no end-of-month invoice from us.</p>
      <div class="price">
        <b>{{ $percentLabel }}</b>
        <span>of each membership payment to ShootingSports, plus R{{ $pricing::nrl22TransactionRand() }} per paid match transaction. Paystack extra, on top.</span>
      </div>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  {{-- 2. What NRL22 runs today. ------------------------------ --}}
  <section class="slide">
    <p class="eyebrow">Where NRL22's admin sits today</p>
    <h2>Volunteers and spreadsheets.</h2>
    <p class="lede">NRL22 is a volunteer organisation. The admin has grown, and the people doing it have day jobs.</p>
    <div class="duo">
      <div class="duo-col duo-col--before">
        <h3>Today</h3>
        <ul>
          <li>Membership list kept on a spreadsheet</li>
          <li>EFT confirmations across weeks</li>
          <li>Renewals chased one-by-one</li>
          <li>Each Match Director keeps their own entries list</li>
          <li>Member vs non-member checked by hand on the day</li>
          <li>No one place with who is still a paid member</li>
        </ul>
      </div>
      <div class="duo-col duo-col--after">
        <h3>With ShootingSports</h3>
        <ul>
          <li>Members join and renew on the site</li>
          <li>Card or EFT — both are reconciled automatically</li>
          <li>Renewal reminders on a cadence NRL22 sets</li>
          <li>Every Match Director's entries list sits under NRL22</li>
          <li>Member rate applied at checkout, no human in the loop</li>
          <li>One live membership roll, filterable, exportable</li>
        </ul>
      </div>
    </div>
  </section>

  {{-- 3. The deal in one slide. ------------------------------ --}}
  <section class="slide">
    <p class="eyebrow">The arrangement</p>
    <h2>Two prices. Both come off the top.</h2>
    <p class="lede">NRL22 keeps the ownership. ShootingSports runs the platform. No monthly fee, no unlock fee, no end-of-month invoice to reconcile.</p>
    <div class="grid cards-4">
      <article class="card">
        <span class="num">Memberships</span>
        <h3>{{ $percentLabel }} per membership payment</h3>
        <p>Deducted at source as Paystack's split transaction_charge. The rest settles to NRL22's own Paystack subaccount on Paystack's cycle.</p>
      </article>
      <article class="card">
        <span class="num">Match entries</span>
        <h3>R{{ $pricing::nrl22TransactionRand() }} per paid match transaction</h3>
        <p>Also deducted at source. Each Match Director has their own Paystack subaccount; match money lands with them, not with NRL22 or with us.</p>
      </article>
      <article class="card">
        <span class="num">What we do not charge</span>
        <h3>No monthly fee, no event unlock</h3>
        <p>No hosting fee, no per-match unlock, no price for extra Match Directors joining later. The two percentages above are the whole deal.</p>
      </article>
      <article class="card">
        <span class="num">Paystack</span>
        <h3>Their published SA rate</h3>
        <p>2.9% + R1 excluding VAT on a local card, settled on Paystack's two-to-three-business-day cycle. Nothing we add on top of that.</p>
      </article>
    </div>
  </section>

  {{-- 4. How memberships work. ------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Memberships on the platform</p>
    <h2>Shooters join NRL22 on shootingsports.co.za.</h2>
    <p class="lede">A shooter signs in, finds NRL22, pays the fee NRL22 has set, and is a member the same day. Member status flows into every Match Director's match automatically.</p>
    <ol class="steps steps-5">
      <li class="step"><span class="num">01</span><h3>Open NRL22</h3><p>Public NRL22 page on shootingsports.co.za, with the annual fee NRL22 has set.</p></li>
      <li class="step"><span class="num">02</span><h3>Join</h3><p>Shooter signs in, confirms their details, and pays by card or EFT.</p></li>
      <li class="step"><span class="num">03</span><h3>Paystack settles</h3><p>The membership money lands in NRL22's own Paystack subaccount on Paystack's cycle.</p></li>
      <li class="step"><span class="num">04</span><h3>Member status</h3><p>The shooter's account is now a paid NRL22 member. Every Match Director sees it.</p></li>
      <li class="step"><span class="num">05</span><h3>Renewal</h3><p>A reminder goes out before the membership lapses. Same flow to renew; no spreadsheet to chase.</p></li>
    </ol>
  </section>

  {{-- 5. Where membership money goes. ------------------------ --}}
  <section class="slide">
    <p class="eyebrow">Where the membership money goes</p>
    <h2>Illustrated on an R{{ $illustrativeFee }} membership.</h2>
    <div class="flow">
      <div class="flow-step">
        <x-ss-icon name="users" size="flow" />
        <h3>Member</h3>
        <p>Pays R{{ $illustrativeFee }} for a year of NRL22 membership on the match page or /me/memberships.</p>
      </div>
      <div class="flow-arrow"><x-ss-icon name="arrow-down" size="flow" /></div>
      <div class="flow-step">
        <x-ss-icon name="credit-card" size="flow" />
        <h3>Paystack</h3>
        <p>Deducts the local-card fee (2.9% + R1, excluding VAT) plus 15% VAT on that fee.</p>
      </div>
      <div class="flow-arrow"><x-ss-icon name="arrow-down" size="flow" /></div>
      <div class="flow-step">
        <x-ss-icon name="building-library" size="flow" />
        <h3>NRL22's bank account</h3>
        <p>What remains after Paystack and the {{ $percentLabel }} ShootingSports fee settles direct to NRL22's registered bank account.</p>
      </div>
      <div class="flow-footer">
        <span>ShootingSports on an R{{ $illustrativeFee }} membership</span>
        <b>{{ $pricing::formatRand($membershipSettle['platform']) }}</b>
      </div>
    </div>
    <div class="grid grid-2" style="margin-top:28px">
      <article class="card">
        <span class="num">R{{ $illustrativeFee }} membership fee</span>
        <h3>About {{ $pricing::formatRand($membershipSettle['nrl22']) }} to NRL22</h3>
        <p>Paystack takes about {{ $pricing::formatRand($membershipSettle['paystack_incl_vat']) }} including VAT. {{ $pricing::formatRand($membershipSettle['platform']) }} to ShootingSports as the {{ $percentLabel }} split. The rest is NRL22's.</p>
      </article>
      <article class="card">
        <span class="num">EFT payment</span>
        <h3>Paystack line goes to zero</h3>
        <p>An EFT payment does not pass through Paystack, so Paystack takes nothing on it. The {{ $percentLabel }} to ShootingSports is still due on the gross; we bill it on cycle rather than at source.</p>
      </article>
    </div>
    <p class="fine">Illustrative on R{{ $illustrativeFee }}. NRL22 sets its own fee from the dashboard; a bigger fee grows the ShootingSports share proportionally. Paystack rates at <a href="https://paystack.com/za/pricing" rel="noopener">paystack.com/za/pricing</a>. Settlement on Paystack's two-to-three-business-day cycle.</p>
  </section>

  {{-- 6. Match entries side. --------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Match entries</p>
    <h2>Each Match Director keeps their own payout.</h2>
    <p class="lede">The match side is settled separately, so NRL22 and its Match Directors never have to split cash at the end of the day. R{{ $pricing::nrl22TransactionRand() }} per paid match transaction to ShootingSports; the rest lands with the Match Director.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="map-pin" /><h3>Each MD's subaccount</h3><p>Every Match Director has their own Paystack subaccount. Match entry money lands with the MD, not with NRL22 or ShootingSports.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>Member rate</h3><p>R{{ $pricing::nrl22MemberFeeRand() }} for an active NRL22 member, R{{ $pricing::nrl22NonMemberFeeRand() }} for everyone else — applied automatically at checkout.</p></article>
      <article class="card"><x-ss-icon name="credit-card" /><h3>Online or cash</h3><p>Paystack for cards, cash on the day marked off by the MD. Either way the shooter stays on the entries list.</p></article>
      <article class="card"><x-ss-icon name="receipt" /><h3>Scores on the log</h3><p>Impact link or CSV upload. Matched shooters see the match on their /me/log with the MD's confirmation stamped on it.</p></article>
    </div>
    <p class="fine">The match-side details — flow, the R{{ $pricing::nrl22TransactionRand() }} math, the member/non-member checkout — are in the Match Director deck at <a href="{{ route('presentations.nrl22') }}">shootingsports.co.za/presentations/nrl22</a>.</p>
  </section>

  {{-- 7. A year of memberships. ------------------------------ --}}
  <section class="slide">
    <p class="eyebrow">What a year of memberships leaves NRL22</p>
    <h2>See what a year of membership leaves NRL22.</h2>
    <p class="lede">Drag the fee NRL22 would charge and the number of paid memberships for the year. ShootingSports' {{ $percentLabel }} stays flat as a share of revenue while Paystack scales with the fee.</p>
    @include('presentations.partials.calculator-nrl22-owner')
  </section>

  {{-- 8. Reports & management. ------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">What NRL22 sees</p>
    <h2>One live membership roll.</h2>
    <div class="grid cards-4">
      <article class="card">
        <x-ss-icon name="clipboard-check" />
        <h3>The register</h3>
        <p>Who is a paid member right now, who has lapsed, who has renewed. Filter by expiry, by province, by match attendance.</p>
      </article>
      <article class="card">
        <x-ss-icon name="arrow-right" />
        <h3>Set the fee</h3>
        <p>NRL22 sets the annual membership fee from the dashboard. Change it, and the next renewal invoice goes out at the new amount.</p>
      </article>
      <article class="card">
        <x-ss-icon name="receipt" />
        <h3>Renewal cadence</h3>
        <p>Renewal reminders go out a month before, a week before, and on the day. NRL22 can change the cadence; no code change needed.</p>
      </article>
      <article class="card">
        <x-ss-icon name="trophy" />
        <h3>CSV any time</h3>
        <p>Download the live member list as a CSV for NRL22's own records or an annual report.</p>
      </article>
    </div>
  </section>

  {{-- 9. Before memberships open. ---------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Before memberships open</p>
    <h2>Activate NRL22's payout account.</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>One merchant</h3>
        <p>ShootingSports is the Paystack merchant. NRL22 does not need its own Paystack login.</p>
      </article>
      <article class="card">
        <h3>What we need</h3>
        <p>A bank confirmation letter for NRL22's account, the organisation's CIPC number (or the signatory's SA ID), and the bank details.</p>
      </article>
      <article class="card">
        <h3>Held, then deleted</h3>
        <p>The documents sit on file only until the payout account is confirmed with Paystack. Once confirmed, they are deleted — the account number and ID stay encrypted; the letter and the ID copy do not.</p>
      </article>
      <article class="card">
        <h3>Then it is live</h3>
        <p>Paystack confirms the account name at the bank, staff mark it Active, and members can join and renew online.</p>
      </article>
    </div>
    <p class="fine">Payouts are processed by Paystack on their standard South Africa cycle. Each Match Director's subaccount is a separate, parallel setup — one activation per payout bank account, same document-and-delete policy.</p>
  </section>

  {{-- 10. Who does what. ------------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Who does what</p>
    <h2>NRL22 owns it. We run it.</h2>
    <div class="grid grid-2">
      <article class="card">
        <span class="num">NRL22</span>
        <h3>The organisation</h3>
        <p>Owns the register. Sets the annual membership fee and the two match fees. Decides the rules of membership. Approves every Match Director. Money settles to NRL22's bank.</p>
      </article>
      <article class="card">
        <span class="num">ShootingSports</span>
        <h3>The platform</h3>
        <p>Runs the site, the payments, the invoicing, the renewal reminders. Keeps the member rate applied at checkout on every match. {{ $percentLabel }} on the membership and R{{ $pricing::nrl22TransactionRand() }} on the match — nothing else.</p>
      </article>
    </div>
    <p class="fine">Match Directors run their own matches on the platform under NRL22. See the Match Director deck for that side of the deal.</p>
  </section>

  {{-- 11. Close. --------------------------------------------- --}}
  <section class="slide slide--forest">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">The offer</p>
      <h1>Your next year of members starts here.</h1>
      <p class="lede">Send NRL22's bank details and the SA ID or CIPC number for the organisation on the account. We'll activate NRL22's payout account and shooters can start joining on shootingsports.co.za.</p>
      <ul class="includes">
        <li>{{ $percentLabel }} to ShootingSports on each membership payment</li>
        <li>R{{ $pricing::nrl22TransactionRand() }} to ShootingSports per paid match transaction (on the Match Director's side)</li>
        <li>Paystack's standard South Africa processing fee (direct to NRL22's bank)</li>
        <li>No monthly fee. No event unlock. No invoice from us at the end of the month.</li>
      </ul>
    </div>
    <div class="pair">
      <a href="{{ route('contact') }}">Request a payout account → shootingsports.co.za/contact</a>
      <a href="{{ route('presentations.nrl22') }}">The Match Director side → /presentations/nrl22</a>
    </div>
  </section>

@endsection
