@extends('presentations.layout')

@section('title', 'ShootingSports for NRL22 Match Directors')
@section('description', 'Online entries, cash on the day, scores from Impact, and a CSV of who has paid — for the NRL22 Match Director. R10 per paid transaction to ShootingSports; Paystack is extra.')

@section('slides')

  {{--
      Match Directors receive this deck as a link; it is not presented
      from the stage. Hide the Speaker notes chrome button so the
      recipient never sees an empty notes pane.
  --}}
  <style>
    [data-ctrl="notes"] { display: none !important; }
  </style>

  {{-- 1. Hero. ----------------------------------------------- --}}
  <section class="slide slide--forest is-active">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For NRL22 Match Directors</p>
      <div class="title-block">
        <h1>Your match.<br>Your money.<br>Our admin.</h1>
      </div>
      <p class="lede">Online entries. Cash on the day. Scores on the shooter's log. Money in your bank account on Paystack's cycle, with no payout request.</p>
      <div class="price">
        <b>R{{ \App\Support\PresentationPricing::nrl22TransactionRand() }}</b>
        <span>per paid transaction. No monthly fee. No event unlock. Paystack extra.</span>
      </div>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  {{-- 2. The day as it is. ----------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Why NRL22 asked for this</p>
    <h2>Run the match, not the admin.</h2>
    <p class="lede">A NRL22 match director is a volunteer juggling WhatsApp entries, EFT confirmations, a members list, a cash box, and scores at the end of the day.</p>
    <div class="duo">
      <div class="duo-col duo-col--before">
        <h3>Today</h3>
        <ul>
          <li>WhatsApp and email entries</li>
          <li>Manual member vs non-member check</li>
          <li>EFT confirmations across weeks</li>
          <li>Cash counted on the day</li>
          <li>Scores typed into a spreadsheet</li>
          <li>Separate list to NRL22 for membership</li>
        </ul>
      </div>
      <div class="duo-col duo-col--after">
        <h3>With ShootingSports</h3>
        <ul>
          <li>Online entries on the match page</li>
          <li>Member vs non-member picked by NRL22 membership</li>
          <li>Paystack settles direct to your bank</li>
          <li>Cash marked on the entries list when received</li>
          <li>Scores from Impact, or a CSV upload</li>
          <li>NRL22 keeps the membership desk</li>
        </ul>
      </div>
    </div>
  </section>

  {{-- 3. Full match calendar. -------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">On the site today</p>
    <h2>The full NRL22 match calendar.</h2>
    <p class="lede">Every published NRL22 match sits on the national calendar, alongside every other sport in the country. Shooters discover it the same way they discover any other match.</p>
    <div class="shots">
      <figure>
        <div class="shot-frame">
          <img src="/presentations/calendar.png" alt="The national calendar, filtered as a list of upcoming matches">
        </div>
        <figcaption>The calendar</figcaption>
      </figure>
      <figure>
        <div class="shot-frame">
          <img src="/presentations/club.png" alt="A public club page, with the club name, sports and a link to its own site">
        </div>
        <figcaption>A club page</figcaption>
      </figure>
      <figure>
        <div class="shot-frame">
          <img src="/presentations/match.png" alt="A public match page, with the date, the club and a map pin on the venue">
        </div>
        <figcaption>A match page</figcaption>
      </figure>
    </div>
  </section>

  {{-- 4. Register, then pay. --------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Entries</p>
    <h2>Register first. Pay online, or pay cash.</h2>
    <p class="lede">The shooter registers before any money moves. On the day, they pay online or hand you cash. Either way, they stay on the list.</p>
    <ol class="steps steps-5">
      <li class="step"><span class="num">01</span><h3>Open the match</h3><p>Public match page on shootingsports.co.za, with date, venue and divisions.</p></li>
      <li class="step"><span class="num">02</span><h3>Register</h3><p>Shooter signs in, picks a division, lands on the entries list.</p></li>
      <li class="step"><span class="num">03</span><h3>Pay online</h3><p>Paystack charges the card and settles to your bank account.</p></li>
      <li class="step"><span class="num">04</span><h3>Or pay cash</h3><p>Hands you cash at registration. You mark the payment on the list.</p></li>
      <li class="step"><span class="num">05</span><h3>On the list</h3><p>Who registered, who has paid, by which method. Download a CSV.</p></li>
    </ol>
  </section>

  {{-- 5. Member vs non-member. ------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Match fees — next year</p>
    <h2>R{{ \App\Support\PresentationPricing::nrl22MemberFeeRand() }} member. R{{ \App\Support\PresentationPricing::nrl22NonMemberFeeRand() }} non-member.</h2>
    <div class="grid grid-2">
      <div>
        <div class="facts">
          <div class="fact"><span>Member</span><p>Active NRL22 membership on the shooter. Pays <strong>R{{ \App\Support\PresentationPricing::nrl22MemberFeeRand() }}</strong>.</p></div>
          <div class="fact"><span>Non-member</span><p>Everyone else. Pays <strong>R{{ \App\Support\PresentationPricing::nrl22NonMemberFeeRand() }}</strong>.</p></div>
          <div class="fact"><span>Who chooses</span><p>Automatic from the shooter's NRL22 membership on their account. The Match Director does not check a list.</p></div>
        </div>
      </div>
      <article class="card">
        <h3>Set by NRL22</h3>
        <p>NRL22 sets the two match fees from their dashboard. The Match Director publishes the match and takes the entries; the right rate is applied to each shooter at checkout.</p>
      </article>
    </div>
  </section>

  {{-- 6. Memberships on the platform. ------------------------ --}}
  <section class="slide">
    <p class="eyebrow">Memberships</p>
    <h2>NRL22 memberships live on shootingsports.co.za.</h2>
    <p class="lede">NRL22 owns the membership register. ShootingSports runs the desk — shooters sign up and renew on the site, pay by Paystack or EFT, and NRL22's money settles to NRL22's bank account.</p>
    <div class="grid cards-4">
      <article class="card">
        <x-ss-icon name="users" />
        <h3>Sign up online</h3>
        <p>A shooter joins NRL22 from shootingsports.co.za. Their member status shows up on the match page at checkout the same day.</p>
      </article>
      <article class="card">
        <x-ss-icon name="credit-card" />
        <h3>Pay by card or EFT</h3>
        <p>Paystack for cards; EFT as a fallback for anyone who prefers it. Membership money settles to NRL22's own Paystack subaccount, not to any Match Director.</p>
      </article>
      <article class="card">
        <x-ss-icon name="receipt" />
        <h3>NRL22 sets the fee</h3>
        <p>NRL22 sets the annual fee from their dashboard. Change it, and the next renewal invoice goes out at the new amount.</p>
      </article>
      <article class="card">
        <x-ss-icon name="clipboard-check" />
        <h3>Renewals on cue</h3>
        <p>Renewal reminders go out before a membership lapses. No one has to chase a spreadsheet to find out who is still a member.</p>
      </article>
    </div>
    <p class="fine">Member status is used by every Match Director's match to apply R{{ \App\Support\PresentationPricing::nrl22MemberFeeRand() }} at checkout. If a shooter's membership lapses, the next entry falls back to the R{{ \App\Support\PresentationPricing::nrl22NonMemberFeeRand() }} rate automatically.</p>
  </section>

  {{-- 7. Who is paid where. ---------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">How NRL22 is set up on the platform</p>
    <h2>Each Match Director gets their own payout.</h2>
    <p class="lede">NRL22 is the parent organisation. Clubs sit under it for listing. Each Match Director has their own organisation with their own Paystack subaccount, so match entry fees land in that bank account. NRL22 keeps the membership payout for itself.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="globe" /><h3>NRL22</h3><p>The parent organisation. Owns the membership register and the membership payout.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>Clubs under NRL22</h3><p>Listed as child organisations so a shooter can find NRL22 and its clubs on the directory.</p></article>
      <article class="card"><x-ss-icon name="map-pin" /><h3>Match Director</h3><p>An organisation the MD controls, with their own payout account. They host their matches on that organisation.</p></article>
      <article class="card"><x-ss-icon name="building-library" /><h3>Two bank accounts</h3><p>Match entries settle to the Match Director's bank. Memberships settle to NRL22's bank. No cross-mixing.</p></article>
    </div>
    <p class="fine">One ShootingSports Paystack merchant. The Match Director does not need a Paystack login. The payout account is created by submitting a bank account and SA ID or CIPC number.</p>
  </section>

  {{-- 7. Where the money goes (own flow). -------------------- --}}
  @php
    $pricing = \App\Support\PresentationPricing::class;
    $memberSettle = $pricing::nrl22CardSettlement($pricing::nrl22MemberFeeRand());
    $nonMemberSettle = $pricing::nrl22CardSettlement($pricing::nrl22NonMemberFeeRand());
  @endphp
  <section class="slide">
    <p class="eyebrow">Where the money goes</p>
    <h2>Shooter pays. Match Director is paid.</h2>
    <div class="flow">
      <div class="flow-step">
        <x-ss-icon name="users" size="flow" />
        <h3>Shooter</h3>
        <p>Pays R{{ $pricing::nrl22MemberFeeRand() }} as a member, or R{{ $pricing::nrl22NonMemberFeeRand() }} as a non-member, on the match page.</p>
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
        <h3>Your bank account</h3>
        <p>What is left settles direct to the Match Director's registered bank account on Paystack's cycle. No payout request.</p>
      </div>
      <div class="flow-footer">
        <span>ShootingSports per paid transaction</span>
        <b>R{{ $pricing::nrl22TransactionRand() }}</b>
      </div>
    </div>
    <div class="grid grid-2" style="margin-top:28px">
      <article class="card">
        <span class="num">R{{ $pricing::nrl22MemberFeeRand() }} member entry</span>
        <h3>About {{ $pricing::formatRand($memberSettle['director']) }} to you</h3>
        <p>Paystack takes about {{ $pricing::formatRand($memberSettle['paystack_incl_vat']) }} including VAT. R{{ $pricing::nrl22TransactionRand() }} to ShootingSports. The rest is yours.</p>
      </article>
      <article class="card">
        <span class="num">R{{ $pricing::nrl22NonMemberFeeRand() }} non-member entry</span>
        <h3>About {{ $pricing::formatRand($nonMemberSettle['director']) }} to you</h3>
        <p>Paystack takes about {{ $pricing::formatRand($nonMemberSettle['paystack_incl_vat']) }} including VAT. R{{ $pricing::nrl22TransactionRand() }} to ShootingSports. The rest is yours.</p>
      </article>
    </div>
    <p class="fine">Paystack's published South Africa rates at <a href="https://paystack.com/za/pricing" rel="noopener">paystack.com/za/pricing</a>. The fee on a real payment is the amount Paystack reports on that transaction. Settlement is on Paystack's South Africa cycle, typically two to three business days, subject to Paystack and the bank.</p>
  </section>

  {{-- 8. What a match costs. --------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">What a match costs</p>
    <h2>See what a match leaves you.</h2>
    <p class="lede">Fees stay at R{{ $pricing::nrl22MemberFeeRand() }} and R{{ $pricing::nrl22NonMemberFeeRand() }}. Set the two headcounts; the ShootingSports fee stays flat at R{{ $pricing::nrl22TransactionRand() }} per paid transaction while Paystack scales with revenue.</p>
    @include('presentations.partials.calculator-nrl22')
  </section>

  {{-- 9. Scores. --------------------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Scores</p>
    <h2>Impact link, or CSV.</h2>
    <p class="lede">Finish the match on the range. Bring the scores across so every matched shooter sees your match on their log.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="arrow-right" /><h3>From Impact</h3><p>Paste the Impact match URL. Shooters and scores are pulled from the live scores endpoint.</p></article>
      <article class="card"><x-ss-icon name="receipt" /><h3>From a CSV</h3><p>Our template: name, email, division, placing, field size, score. Download it from the Results tab.</p></article>
      <article class="card"><x-ss-icon name="clipboard-check" /><h3>Confirmed</h3><p>Matched shooters land on their /me/log with your confirmation stamped on the entry.</p></article>
      <article class="card"><x-ss-icon name="trophy" /><h3>Re-upload safe</h3><p>Fix a row by editing the CSV and re-importing. Rows are updated, not duplicated.</p></article>
    </div>
  </section>

  {{-- 10. Before entries open. ------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Before entries open</p>
    <h2>Activate your payout account.</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>One merchant</h3>
        <p>ShootingSports is the Paystack merchant. The Match Director does not need their own Paystack login.</p>
      </article>
      <article class="card">
        <h3>What we need</h3>
        <p>Your bank confirmation letter, your SA ID (or the organisation's CIPC number), and your bank details.</p>
      </article>
      <article class="card">
        <h3>Held, then deleted</h3>
        <p>The documents sit on file only until the payout account is confirmed with Paystack. Once confirmed, they are deleted — the account number and ID stay encrypted; the letter and the ID copy do not.</p>
      </article>
      <article class="card">
        <h3>Then it is live</h3>
        <p>Paystack confirms the account name at the bank, staff mark it Active, and from that point shooters can pay for your matches online.</p>
      </article>
    </div>
    <p class="fine">Payouts are processed by Paystack on their standard South Africa cycle. Settlement timing is subject to Paystack's current terms and your bank's processing.</p>
  </section>

  {{-- 11. Who does what. ------------------------------------- --}}
  <section class="slide">
    <p class="eyebrow">Who does what</p>
    <h2>NRL22 owns the register. We run the desk. You run the match.</h2>
    <div class="grid grid-2">
      <article class="card">
        <span class="num">NRL22</span>
        <h3>The organisation</h3>
        <p>Owns the member register, sets the annual membership fee and the two match fees, decides who is in and who is not. Money settles to NRL22's bank.</p>
      </article>
      <article class="card">
        <span class="num">Match Director</span>
        <h3>The match</h3>
        <p>Publishes the match, takes the entries, marks cash paid, confirms attendance, brings the scores across.</p>
      </article>
    </div>
    <p class="fine">Everything else — joining, renewing, invoicing, chasing lapsed members, taking payments, splitting member and non-member rates at checkout — ShootingSports runs on the platform.</p>
  </section>

  {{-- 12. Close. --------------------------------------------- --}}
  <section class="slide slide--forest">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Get started</p>
      <h1>Your next NRL22 match starts here.</h1>
      <p class="lede">Send your organisation's bank details and your SA ID or CIPC number. We'll activate your payout account and your next match can take entries on shootingsports.co.za.</p>
      <ul class="includes">
        <li>R{{ \App\Support\PresentationPricing::nrl22TransactionRand() }} to ShootingSports per paid transaction</li>
        <li>Paystack's standard South Africa processing fee (direct to your bank)</li>
        <li>No monthly fee. No event unlock. No payout request.</li>
      </ul>
    </div>
    <div class="pair">
      <a href="{{ route('contact') }}">Request a payout account → shootingsports.co.za/contact</a>
      <a href="{{ route('home') }}">Back to shootingsports.co.za</a>
    </div>
  </section>

@endsection
