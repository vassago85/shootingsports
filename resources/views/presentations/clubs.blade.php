@extends('presentations.layout')

@section('title', 'ShootingSports for clubs')
@section('description', 'A national register for South African shooting clubs. Membership, matches and payments in one Club Desk, with no transaction commission.')

@section('slides')

  {{-- 1. Hero. ----------------------------------------------- --}}
  <section class="slide slide--forest is-active" data-notes="Open with who the club is to itself, not the product list. The club keeps its members, its matches and its money. ShootingSports does the administration around all three. Zero platform commission is the sentence they will remember.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">For clubs</p>
      <div class="title-block">
        <h1>Your club.<br>Your members.<br>Your money.</h1>
      </div>
      <p class="lede">Everything your shooting club needs to manage its members, run its matches and grow its community — in one connected platform.</p>
      <div class="price">
        <b>R{{ \App\Support\PresentationPricing::clubMonthlyRand() }}</b>
        <span>per month. 0% transaction commission. Direct settlements to your club.</span>
      </div>
    </div>
    <p class="url"><a href="{{ route('home') }}">shootingsports.co.za</a></p>
  </section>

  {{-- 2. Before / after. ------------------------------------- --}}
  <section class="slide" data-notes="Do not criticise clubs for how they work today. Acknowledge that committees are volunteers juggling five systems. The point is to show that one platform collapses all of that work into one Desk. Walk the two columns, not every bullet.">
    <p class="eyebrow">Why clubs use it</p>
    <h2>Spend more time running your club.<br>Less time administering it.</h2>
    <p class="lede">Most club committees are volunteers managing membership spreadsheets, EFT confirmations, WhatsApp entries and manual reconciliation. ShootingSports brings these threads together.</p>
    <div class="duo">
      <div class="duo-col duo-col--before">
        <h3>Before</h3>
        <ul>
          <li>Membership spreadsheets</li>
          <li>Manual renewal reminders</li>
          <li>EFT payment confirmations</li>
          <li>WhatsApp match entries</li>
          <li>Separate results files</li>
          <li>Manual attendance records</li>
          <li>Time-consuming reconciliation</li>
        </ul>
      </div>
      <div class="duo-col duo-col--after">
        <h3>With ShootingSports</h3>
        <ul>
          <li>Centralised membership records</li>
          <li>Automated renewal reminders</li>
          <li>Online payments direct to your club</li>
          <li>Integrated match entries</li>
          <li>Results and attendance management</li>
          <li>Committee reporting</li>
          <li>One Club Desk</li>
        </ul>
      </div>
    </div>
  </section>

  {{-- 3. Free national listing. ------------------------------ --}}
  <section class="slide" data-notes="This is the offer that needs no subscription. Public page, matches on the calendar, discovery by province and sport, enquiries, followers. A club does not need to subscribe simply to be discovered on ShootingSports. The subscription is for the Desk, not the listing.">
    <p class="eyebrow">A free listing</p>
    <h2>Put your club on the national map.</h2>
    <p class="lede">Your club becomes part of South Africa's national shooting-sports directory. Shooters find you by sport, by province, on the calendar and on the map — without you joining a federation or paying a listing fee.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="globe" /><h3>Your club page</h3><p>A public page with your sports, your ranges, your contact and your upcoming matches.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>The directory</h3><p>Listed alongside every other club on the same terms, searchable by name, town or sport.</p></article>
      <article class="card"><x-ss-icon name="calendar-check" /><h3>Your matches</h3><p>Every event you publish lands on the national calendar, the month view and the map.</p></article>
      <article class="card"><x-ss-icon name="envelope" /><h3>Followers &amp; enquiries</h3><p>Shooters follow the club and reach out through the listing's contact address.</p></article>
    </div>
    <p class="fine">A public club listing is free. There is no requirement to subscribe simply to appear on ShootingSports.</p>
  </section>

  {{-- 3b. What a shooter actually sees on the site today. --- --}}
  @include('presentations.partials.looks')

  {{-- 4. Distribution and reach. ----------------------------- --}}
  <section class="slide" data-notes="This is the reach argument. Shooters already come to ShootingSports to see what is on this weekend. Every match a subscribed club publishes gets picked up by the calendar, the weekly digest, and — for Pro followers — an entries-open push. Do not imply free shooters get the full notification set.">
    <p class="eyebrow">Discovery</p>
    <h2>Your next match already has an audience.</h2>
    <p class="lede">Shooters can follow your club and the sports they participate in, so they stay informed without your committee running another mailing list.</p>
    <div class="grid cards-4">
      <article class="card"><h3>National calendar</h3><p>Filtered by sport, province and month. Your match sits with every other.</p></article>
      <article class="card"><h3>This Weekend</h3><p>A personalised front page of matches a shooter can get to this Saturday or Sunday.</p></article>
      <article class="card"><h3>Weekly digest</h3><p>A Monday email summarising the week ahead for every club and sport a shooter follows.</p></article>
      <article class="card"><h3>Pro follower alerts</h3><p>A Pro shooter following your club gets a push the moment a new match is published and entries open.</p></article>
    </div>
    <p class="fine">Publish once, and ShootingSports helps the right audience discover it.</p>
  </section>

  {{-- 5. Membership database. -------------------------------- --}}
  <section class="slide" data-notes="This is the Desk, not a mock-up. The members register is where the secretary spends her time. Status, category, join date, expiry, all in one place. The screenshot is from the local Desk showcase seeder — representative data, no real members.">
    <p class="eyebrow">The members register</p>
    <h2>Know who your members are.</h2>
    <p class="lede">Give your committee a clear, accurate view of your club's membership without maintaining separate spreadsheets.</p>
    <div class="big-shot">
      <div class="shot-frame">
        <img src="/presentations/desk-members.png" alt="The Members register in the Club Desk, showing status and category badges on every row.">
      </div>
      <div class="annotations">
        <div><span>Status</span><p>Active, Expiring, Lapsed, Applied — every row carries a badge.</p></div>
        <div><span>Categories</span><p>Senior, Junior, Life, Honorary — set your own, with a fee per category.</p></div>
        <div><span>Renewals</span><p>Expiry date on every member feeds the automatic reminder schedule.</p></div>
        <div><span>Applications</span><p>Shooters can apply from your public club page; approvals land here.</p></div>
      </div>
    </div>
  </section>

  {{-- 6. Renewal flow. --------------------------------------- --}}
  <section class="slide" data-notes="This is the yearly cycle in five beats. One Desk action issues the invoice batch. The scheduler sends the three reminders on T-30, T-14, T-7. The member clicks a signed link in the email and chooses Renew or Resign. The club's records update to match.">
    <p class="eyebrow">Renewals that manage themselves</p>
    <h2>Let your members take care of their renewals.</h2>
    <p class="lede">Automated reminders allow members to respond directly without creating unnecessary work for your secretary or treasurer.</p>
    <ol class="steps steps-5">
      <li class="step"><span class="num">01</span><h3>Renewal due</h3><p>Issue the annual batch from the Desk in one action. Every billable member gets an Issued invoice at their category fee.</p></li>
      <li class="step"><span class="num">02</span><h3>Reminder sent</h3><p>The scheduler emails every member 30, 14 and 7 days before their expiry. One email per threshold per cycle.</p></li>
      <li class="step"><span class="num">03</span><h3>Member chooses</h3><p>The reminder email includes signed links to <strong>Renew &amp; pay</strong>, <strong>Renew without invoice</strong> or <strong>Resign</strong>.</p></li>
      <li class="step"><span class="num">04</span><h3>Action taken</h3><p>Renew &amp; pay settles to your bank through Paystack. Resign voids the invoice and audits the status change.</p></li>
      <li class="step"><span class="num">05</span><h3>Records updated</h3><p>The register reflects the member's choice immediately. No chasing. No mail-merge.</p></li>
    </ol>
    <p class="fine">Less chasing. Fewer emails. More accurate membership records.</p>
  </section>

  {{-- 7. Match management. ----------------------------------- --}}
  <section class="slide" data-notes="The same Desk that runs members also runs matches. From the public match page to the organiser's entries list, one flow. If the club is on the subscription, entries can be taken on the platform; otherwise the listing still lives, linking out to whatever form they already use.">
    <p class="eyebrow">Match management</p>
    <h2>From publishing your match to closing entries.</h2>
    <p class="lede">Manage your club's events from the same platform that manages your membership.</p>
    <div class="grid cards-6">
      <article class="card"><x-ss-icon name="calendar-check" /><h3>Publish</h3><p>Create and publish a match with date, venue, sport and divisions.</p></article>
      <article class="card"><x-ss-icon name="receipt" /><h3>Fees</h3><p>Set an entry fee per division. Each entry snapshots the amount.</p></article>
      <article class="card"><x-ss-icon name="credit-card" /><h3>Entries</h3><p>Shooters register and pay through the match page. Fees settle straight to the club.</p></article>
      <article class="card"><x-ss-icon name="shield-check" /><h3>Capacity</h3><p>Mark a match full and the Enter button suppresses on the public page.</p></article>
      <article class="card"><x-ss-icon name="envelope" /><h3>Updates</h3><p>Edit a match once; followers who saved it get a change alert.</p></article>
      <article class="card"><x-ss-icon name="users" /><h3>Participants</h3><p>One list, searchable, with payment status and division.</p></article>
    </div>
  </section>

  {{-- 8. Match day. ------------------------------------------ --}}
  <section class="slide" data-notes="Match day is the moment the admin needs to disappear. On-site registration, attendance confirmation in one click. DeadCenter admin and support is optional per event, not part of the subscription. Do not imply DeadCenter supports every sport — qualify.">
    <p class="eyebrow">Match day</p>
    <h2>Focus on running the event.</h2>
    <p class="lede">Give your match directors access to the information they need before, during and after a match.</p>
    <div class="grid cards-6">
      <article class="card"><x-ss-icon name="cursor-arrow-ripple" /><h3>On-site entries</h3><p>Take registrations on the day without leaving the Desk.</p></article>
      <article class="card"><x-ss-icon name="check-circle" /><h3>Attendance</h3><p>Confirm a shooter attended with one click; bulk-confirm a whole squad.</p></article>
      <article class="card"><x-ss-icon name="chart-bar" /><h3>Offline scoring</h3><p>DeadCenter admin and support is optional on each event, for the formats it covers, with sync back when you reconnect.</p></article>
    </div>
    <p class="fine">DeadCenter admin and support is optional on each event and is charged separately. Paper scoring does not use it. It covers the disciplines DeadCenter formally supports.</p>
  </section>

  {{-- 9. Results + log sync. --------------------------------- --}}
  <section class="slide" data-notes="This is the bridge from the organiser's record to the shooter's record. Upload the results CSV, every shooter matched by email lands on their /me/log with a director-confirmed tick. The club creates a reliable record of participation without extra admin.">
    <p class="eyebrow">Results and log sync</p>
    <h2>Your results do more than announce a winner.</h2>
    <p class="lede">Upload results using a downloadable CSV template. Every shooter matched by email lands on their personal ShootingSports log with the match details already filled in.</p>
    <div class="grid grid-2">
      <div>
        <div class="facts">
          <div class="fact"><span>Template</span><p>Download a CSV with the exact columns the uploader expects.</p></div>
          <div class="fact"><span>Fields</span><p>Name, email, division, placing, field size and score — one row per shooter.</p></div>
          <div class="fact"><span>Idempotent</span><p>Re-uploading the same sheet updates rows instead of duplicating them.</p></div>
          <div class="fact"><span>Confirmed</span><p>Matched shooters get a director-confirmed tick on their log automatically.</p></div>
        </div>
      </div>
      <ol class="steps">
        <li class="step"><span class="num">01</span><h3>Match completed</h3><p>Score sheet in hand, or imported from Impact where supported.</p></li>
        <li class="step"><span class="num">02</span><h3>Results uploaded</h3><p>Drag the CSV onto the Results tab in the Desk. Preview before commit.</p></li>
        <li class="step"><span class="num">03</span><h3>Log updated</h3><p>Every matched shooter sees your match on their /me/log with the Confirmed tick.</p></li>
      </ol>
    </div>
  </section>

  {{-- 10. Dedicated status support. -------------------------- --}}
  <section class="slide" data-notes="Qualify carefully. ShootingSports does not award or renew dedicated status. The platform stores director-confirmed attendance that can be exported for the body that asks for it. NATSHOOT and SA Hunters exports count director-confirmed rows only; NRAPA and FOSA follow their existing supported export rules.">
    <p class="eyebrow">Dedicated status support</p>
    <h2>Give your members a record they can rely on.</h2>
    <p class="lede">Match directors can confirm attendance through an uploaded results CSV or directly from the match entries list. Confirmed participation appears in the shooter's personal ShootingSports log.</p>
    <div class="grid cards-4">
      <article class="card"><x-ss-icon name="check-circle" /><h3>Director-confirmed</h3><p>The organiser's confirmation is stamped on the shooter's log with the organiser's name and date.</p></article>
      <article class="card"><x-ss-icon name="clipboard-check" /><h3>Attendance without a score</h3><p>Shooters who turned up but did not finish on the sheet can still be ticked attended.</p></article>
      <article class="card"><x-ss-icon name="trophy" /><h3>Kept for the long term</h3><p>Confirmed records are kept regardless of the shooter's plan. Match snapshots survive event edits.</p></article>
      <article class="card"><x-ss-icon name="chart-bar" /><h3>Exports where supported</h3><p>Dedicated-status exports feed NATSHOOT and SA Hunters from director-confirmed rows only; NRAPA and FOSA follow their existing supported export rules.</p></article>
    </div>
    <p class="fine">Dedicated-status recognition and renewal requirements remain subject to each association's own rules. ShootingSports stores the record; the association issues the status.</p>
  </section>

  {{-- 11. Payments and settlement. --------------------------- --}}
  @include('presentations.partials.settlement', ['audience' => 'clubs'])

  {{-- 12. Committee reporting. ------------------------------- --}}
  <section class="slide" data-notes="This is what the committee reads before the AGM. Membership tiles, invoice status, lapsed-member count, revenue by category. The screenshot is from the local showcase seeder — representative data, no real members. Do not invent reports that do not exist.">
    <p class="eyebrow">Reporting</p>
    <h2>Give your committee visibility.</h2>
    <p class="lede">Authorised committee members see accurate information without asking the secretary for a spreadsheet.</p>
    <div class="big-shot">
      <div class="shot-frame">
        <img src="/presentations/desk-reports.png" alt="The membership reports page, showing revenue, open invoices, renewals due and active-member tiles, with status and category breakdowns.">
      </div>
      <div class="annotations">
        <div><span>Headline tiles</span><p>Revenue, open invoices, renewals due, active members — all against the current year.</p></div>
        <div><span>By status</span><p>Active, Expiring, Lapsed, Resigned, Applied — counted honestly.</p></div>
        <div><span>By category</span><p>Senior, Junior and the rest, with revenue per category.</p></div>
        <div><span>CSV export</span><p>Every view exports so your treasurer can reconcile in a spreadsheet.</p></div>
      </div>
    </div>
  </section>

  {{-- 13. Pricing table. ------------------------------------- --}}
  <section class="slide slide--forest" data-notes="R500 a month is the price in the product. Annual is intentionally unpriced. Repeat: listing is free, the subscription is for the Desk. The per-member table is an illustration — the fee is a flat club fee, not charged per head.">
    <p class="eyebrow">Price</p>
    <h2>One subscription. Your entire club.</h2>
    <div class="price">
      <b>R{{ \App\Support\PresentationPricing::clubMonthlyRand() }}</b>
      <span>per month. Cancel any time. 0% transaction commission.</span>
    </div>
    <ul class="includes">
      <li>Membership register and categories</li>
      <li>Renewal invoicing and reminders</li>
      <li>Match management and paid entries</li>
      <li>On-site entries and attendance</li>
      <li>Results and director-confirmed logs</li>
      <li>Guest day register</li>
      <li>Committee reporting and CSV exports</li>
      <li>Calendar embed on your own website</li>
    </ul>
    <p class="fine">Paystack processing is additional: 2.9% + R1 per transaction, excluding VAT. The public club listing, event uploads and a link out to your own entry system remain free.</p>
  </section>

  {{-- 14. Interactive calculator. ---------------------------- --}}
  <section class="slide" data-notes="Spread the subscription across the club to make it concrete. R500 across 100 members is R5 per member per month. Then adjust the calculator live — more members, higher membership fee, more matches. Watch Paystack's fee grow as revenue grows. The subscription does not.">
    <p class="eyebrow">What it costs in practice</p>
    <h2>Keep more of your club's revenue.</h2>
    <p class="lede">The subscription is a flat club fee, not a per-member charge. Spread across your membership it becomes small; spread across your match entry revenue it becomes smaller still.</p>
    <table class="cost-table">
      <thead><tr><th>Club membership</th><th>Subscription spread per member, per month</th></tr></thead>
      <tbody>
        <tr><td>25 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(25)) }}</td></tr>
        <tr><td>50 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(50)) }}</td></tr>
        <tr><td>100 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(100)) }}</td></tr>
        <tr><td>150 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(150)) }}</td></tr>
        <tr><td>200 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(200)) }}</td></tr>
        <tr><td>300 members</td><td>{{ \App\Support\PresentationPricing::formatRand(\App\Support\PresentationPricing::clubMonthlyPerMember(300)) }}</td></tr>
      </tbody>
    </table>
    @include('presentations.partials.calculator-club')
  </section>

  {{-- 15. Closing CTA. --------------------------------------- --}}
  <section class="slide slide--forest" data-notes="Close on the two steps that actually work today. Claim the club from its public page or create a new listing from the Desk. The subscription is the follow-up conversation once the club admin is in. If they run one match only, hand them the organiser deck.">
    <img class="logo" src="/ShootingSports-media-pack/logos/horizontal/ShootingSports-horizontal-reversed.png" alt="ShootingSports">
    <div class="grow">
      <p class="eyebrow">Get started</p>
      <h1>Join the national shooting<br>sports community.</h1>
      <div class="grid grid-2">
        <article class="card">
          <span class="num">Free</span>
          <h3>Public listing</h3>
          <p>Your club page, the national directory, public match listings, enquiries and followers.</p>
        </article>
        <article class="card">
          <span class="num">R{{ \App\Support\PresentationPricing::clubMonthlyRand() }} / month</span>
          <h3>Club subscription</h3>
          <p>Everything in the free listing, plus the Members Desk, renewals, integrated paid entries, results and reporting.</p>
        </article>
      </div>
    </div>
    <div class="pair">
      <a href="{{ route('claim') }}">Get your club started → shootingsports.co.za/claim</a>
      <a href="{{ route('contact') }}">Request a demonstration</a>
      <a href="{{ route('presentations.organisers') }}">One match instead</a>
    </div>
  </section>

@endsection
