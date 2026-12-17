@extends('presentations.layout')

@section('title', 'ShootingSports for NLR22 Match Directors')
@section('description', 'Online entries, cash on the day, scores from Impact, and a CSV of who has paid — for the NLR22 Match Director. R10 per paid transaction to ShootingSports; Paystack is extra.')

@section('slides')

  {{-- 1. Hero. ----------------------------------------------- --}}
  <section class="slide slide--forest is-active" data-notes="For NLR22 Match Directors. Lead with what it costs, then why. R10 per paid transaction, no monthly fee, no event unlock. Paystack is separate. Fees next year are R300 member and R350 non-member.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For NLR22 Match Directors</p>
      <div class="title-block">
        <h1>Your match.<br>Your money.<br>Our admin.</h1>
      </div>
      <p class="lede">Online entries. Cash on the day. Scores on the shooter's log. Money in your bank account on Paystack's cycle, with no payout request.</p>
      <div class="price">
        <b>R{{ \App\Support\PresentationPricing::nlr22TransactionRand() }}</b>
        <span>per paid transaction. No monthly fee. No event unlock. Paystack extra.</span>
      </div>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  {{-- 2. The day as it is. ----------------------------------- --}}
  <section class="slide" data-notes="Do not blame Match Directors for how they work today. Volunteers, five systems. The point is one place that collapses the admin without changing match fees or the day on the range. Walk the columns, do not read every line.">
    <p class="eyebrow">Why NLR22 asked for this</p>
    <h2>Run the match, not the admin.</h2>
    <p class="lede">A NLR22 match director is a volunteer juggling WhatsApp entries, EFT confirmations, a members list, a cash box, and scores at the end of the day.</p>
    <div class="duo">
      <div class="duo-col duo-col--before">
        <h3>Today</h3>
        <ul>
          <li>WhatsApp and email entries</li>
          <li>Manual member vs non-member check</li>
          <li>EFT confirmations across weeks</li>
          <li>Cash counted on the day</li>
          <li>Scores typed into a spreadsheet</li>
          <li>Separate list to NLR22 for membership</li>
        </ul>
      </div>
      <div class="duo-col duo-col--after">
        <h3>With ShootingSports</h3>
        <ul>
          <li>Online entries on the match page</li>
          <li>Member vs non-member picked by NLR22 membership</li>
          <li>Paystack settles direct to your bank</li>
          <li>Cash marked on the entries list when received</li>
          <li>Scores from Impact, or a CSV upload</li>
          <li>NLR22 keeps the membership desk</li>
        </ul>
      </div>
    </div>
  </section>

  {{-- 3. Full match calendar. -------------------------------- --}}
  <section class="slide" data-notes="This is live. The full NLR22 programme sits on the national calendar with every other sport. Filter by sport, province, this weekend. These are real pages, not mock-ups.">
    <p class="eyebrow">On the site today</p>
    <h2>The full NLR22 match calendar.</h2>
    <p class="lede">Every published NLR22 match sits on the national calendar, alongside every other sport in the country. Shooters discover it the same way they discover any other match.</p>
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
  <section class="slide" data-notes="This is the Match Director flow NLR22 asked for. A shooter registers first and is on the list. They pay online, or they pay cash on the day. Online is live today — the match takes Paystack and the MD's payout account is Active. Register-first, the cash mark, and the CSV are the NLR22 setup. Do not open an event and imply both options are offered to the same shooter today — a match is set to one or the other right now.">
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
    <p class="fine">Online payments and the entries list are live. Register-first, the cash mark on the list, and the CSV download are the NLR22 setup being added — not something to click through today.</p>
  </section>

  {{-- 5. Member vs non-member. ------------------------------- --}}
  <section class="slide" data-notes="These are next year's NLR22 match fees as given. R300 for an active NLR22 member, R350 for everyone else. Explain that the rate is selected from the shooter's NLR22 membership, so the MD does not have to check anything. Do not open an event and demo picking the rate — that selection is part of the NLR22 setup.">
    <p class="eyebrow">Match fees — next year</p>
    <h2>R{{ \App\Support\PresentationPricing::nlr22MemberFeeRand() }} member. R{{ \App\Support\PresentationPricing::nlr22NonMemberFeeRand() }} non-member.</h2>
    <div class="grid grid-2">
      <div>
        <div class="facts">
          <div class="fact"><span>Member</span><p>Active NLR22 membership on the shooter. Pays <strong>R{{ \App\Support\PresentationPricing::nlr22MemberFeeRand() }}</strong>.</p></div>
          <div class="fact"><span>Non-member</span><p>Everyone else. Pays <strong>R{{ \App\Support\PresentationPricing::nlr22NonMemberFeeRand() }}</strong>.</p></div>
          <div class="fact"><span>Who chooses</span><p>Automatic from the shooter's NLR22 membership on their account. The Match Director does not check a list.</p></div>
        </div>
      </div>
      <article class="card">
        <h3>Set up by NLR22</h3>
        <p>NLR22 keeps the membership register and the two fees. The Match Director publishes the match and takes the entries; the right rate is applied to each shooter at checkout.</p>
      </article>
    </div>
    <p class="fine">Member vs non-member charging at entry is the NLR22 setup being added — it is not switched on in the public match checkout today.</p>
  </section>

  {{-- 6. Who is paid where. ---------------------------------- --}}
  <section class="slide" data-notes="This is the organisation model. NLR22 is the parent. Clubs are children for listing. Match Directors each have their own organisation with their own payout account so entry fees settle direct to them. NLR22's own payout account collects membership payments. One merchant across all of it (ShootingSports on Paystack).">
    <p class="eyebrow">How NLR22 is set up on the platform</p>
    <h2>Each Match Director gets their own payout.</h2>
    <p class="lede">NLR22 is the parent organisation. Clubs sit under it for listing. Each Match Director has their own organisation with their own Paystack subaccount, so match entry fees land in that bank account. NLR22 keeps the membership payout for itself.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="globe" /><h3>NLR22</h3><p>The parent organisation. Owns the membership register and the membership payout.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>Clubs under NLR22</h3><p>Listed as child organisations so a shooter can find NLR22 and its clubs on the directory.</p></article>
      <article class="card"><x-ss-icon name="map-pin" /><h3>Match Director</h3><p>An organisation the MD controls, with their own payout account. They host their matches on that organisation.</p></article>
      <article class="card"><x-ss-icon name="building-library" /><h3>Two bank accounts</h3><p>Match entries settle to the Match Director's bank. Memberships settle to NLR22's bank. No cross-mixing.</p></article>
    </div>
    <p class="fine">One ShootingSports Paystack merchant. The Match Director does not need a Paystack login. The payout account is created by submitting a bank account and SA ID or CIPC number.</p>
  </section>

  {{-- 7. Where the money goes (own flow). -------------------- --}}
  @php
    $pricing = \App\Support\PresentationPricing::class;
    $memberSettle = $pricing::nlr22CardSettlement($pricing::nlr22MemberFeeRand());
    $nonMemberSettle = $pricing::nlr22CardSettlement($pricing::nlr22NonMemberFeeRand());
  @endphp
  <section class="slide" data-notes="Own flow — do not reuse the 0% partial. Shooter pays, Paystack takes its own fee, R10 to ShootingSports, the remainder settles to the Match Director's bank. No payout request. Paystack SA local-card is 2.9% + R1 excl. VAT, then 15% VAT on that fee. Use 'about' — the real fee is whatever Paystack reports on that transaction.">
    <p class="eyebrow">Where the money goes</p>
    <h2>Shooter pays. Match Director is paid.</h2>
    <div class="flow">
      <div class="flow-step">
        <x-ss-icon name="users" size="flow" />
        <h3>Shooter</h3>
        <p>Pays R{{ $pricing::nlr22MemberFeeRand() }} as a member, or R{{ $pricing::nlr22NonMemberFeeRand() }} as a non-member, on the match page.</p>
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
        <b>R{{ $pricing::nlr22TransactionRand() }}</b>
      </div>
    </div>
    <div class="grid grid-2" style="margin-top:28px">
      <article class="card">
        <span class="num">R{{ $pricing::nlr22MemberFeeRand() }} member entry</span>
        <h3>About {{ $pricing::formatRand($memberSettle['director']) }} to you</h3>
        <p>Paystack takes about {{ $pricing::formatRand($memberSettle['paystack_incl_vat']) }} including VAT. R{{ $pricing::nlr22TransactionRand() }} to ShootingSports. The rest is yours.</p>
      </article>
      <article class="card">
        <span class="num">R{{ $pricing::nlr22NonMemberFeeRand() }} non-member entry</span>
        <h3>About {{ $pricing::formatRand($nonMemberSettle['director']) }} to you</h3>
        <p>Paystack takes about {{ $pricing::formatRand($nonMemberSettle['paystack_incl_vat']) }} including VAT. R{{ $pricing::nlr22TransactionRand() }} to ShootingSports. The rest is yours.</p>
      </article>
    </div>
    <p class="fine">Paystack's published South Africa rates at <a href="https://paystack.com/za/pricing" rel="noopener">paystack.com/za/pricing</a>. The fee on a real payment is the amount Paystack reports on that transaction. Settlement is on Paystack's South Africa cycle, typically two to three business days, subject to Paystack and the bank.</p>
  </section>

  {{-- 8. What a match costs. --------------------------------- --}}
  <section class="slide" data-notes="Fees are fixed. The Match Director only supplies the two headcounts. Show them dragging live. Remind the room this is illustrative — one payment per entry, Paystack estimated excluding VAT (same basis as the other decks), excludes the match's other expenses.">
    <p class="eyebrow">What a match costs</p>
    <h2>See what a match leaves you.</h2>
    <p class="lede">Fees stay at R{{ $pricing::nlr22MemberFeeRand() }} and R{{ $pricing::nlr22NonMemberFeeRand() }}. Set the two headcounts; the ShootingSports fee stays flat at R{{ $pricing::nlr22TransactionRand() }} per paid transaction while Paystack scales with revenue.</p>
    @include('presentations.partials.calculator-nlr22')
  </section>

  {{-- 9. Scores. --------------------------------------------- --}}
  <section class="slide" data-notes="Two ways to get scores onto the platform. Paste the Impact match URL — the live-scores endpoint pulls shooters and scores across. Or upload the results CSV with the columns in the template. Re-uploading updates rows, so a typo is fixed by re-running the import. Do not promise that any Impact export file drops in unchanged.">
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
  <section class="slide" data-notes="Activation gate. ShootingSports is the one Paystack merchant; the Match Director's organisation uses a settlement subaccount, not a Paystack login. The payout account needs bank details and an SA ID or CIPC number. Paystack confirms the name at the bank. Staff mark it Active. Only then can shooters pay online here.">
    <p class="eyebrow">Before entries open</p>
    <h2>Activate your payout account.</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>One merchant</h3>
        <p>ShootingSports is the Paystack merchant. The Match Director does not need their own Paystack login.</p>
      </article>
      <article class="card">
        <h3>What we need</h3>
        <p>The Match Director's bank details, plus an SA ID or CIPC number for the organisation on the account.</p>
      </article>
      <article class="card">
        <h3>Name must match</h3>
        <p>Paystack confirms the account name matches at the bank before anything is paid out.</p>
      </article>
      <article class="card">
        <h3>Then it is live</h3>
        <p>Staff mark the account Active. From then on, shooters can pay for your matches online.</p>
      </article>
    </div>
    <p class="fine">Payouts are processed by Paystack on their standard South Africa cycle. Settlement timing is subject to Paystack's current terms and your bank's processing.</p>
  </section>

  {{-- 11. Who does what. ------------------------------------- --}}
  <section class="slide" data-notes="The division of labour between NLR22 and the Match Director. NLR22 keeps the members, the membership money, the fees. The Match Director publishes the match, takes entries, marks cash, confirms attendance, brings scores across. Do not promise NLR22 features that have not been agreed — this slide is the agreed split.">
    <p class="eyebrow">Who does what</p>
    <h2>NLR22 keeps the members. You run the match.</h2>
    <div class="grid grid-2">
      <article class="card">
        <span class="num">NLR22</span>
        <h3>The organisation</h3>
        <p>Keeps the members' register, issues membership invoices, takes the membership payment, sets next year's fees.</p>
      </article>
      <article class="card">
        <span class="num">Match Director</span>
        <h3>The match</h3>
        <p>Publishes the match, takes the entries, marks cash paid, confirms attendance, brings the scores across.</p>
      </article>
    </div>
  </section>

  {{-- 12. Close. --------------------------------------------- --}}
  <section class="slide slide--forest" data-notes="Close on the ask. What we need from each Match Director: the bank account and an SA ID or CIPC number. Point them at contact. Do not link to the club or organiser decks — that would put R10 next to the public 0% price.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Get started</p>
      <h1>Your next NLR22 match starts here.</h1>
      <p class="lede">Send your organisation's bank details and your SA ID or CIPC number. We'll activate your payout account and your next match can take entries on shootingsports.co.za.</p>
      <ul class="includes">
        <li>R{{ \App\Support\PresentationPricing::nlr22TransactionRand() }} to ShootingSports per paid transaction</li>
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
