  <section class="slide" data-notes="We are the only Paystack merchant. The club is a subaccount: a settlement instruction, not a Paystack login. Money goes to their bank. We do not hold it and pay it on. Shooters can pay on the site only after staff mark the payout account Active. A bank change after that goes through the contact form on the site.">
    <p class="eyebrow">Paystack</p>
    <h2>The club is a subaccount. The money settles to the club.</h2>
    <div class="grid cards-4">
      <article class="card">
        <h3>One merchant</h3>
        <p>ShootingSports is the Paystack merchant. The club does not get its own Paystack login.</p>
      </article>
      <article class="card">
        <h3>Their bank</h3>
        <p>A payout account is the subaccount. It tells Paystack which bank account to settle into.</p>
      </article>
      <article class="card">
        <h3>Straight through</h3>
        <p>An entry fee paid on this site settles to that account. We do not take the money first and forward it.</p>
      </article>
      <article class="card">
        <h3>Before it is live</h3>
        <p>A club admin submits bank details and an SA ID or CIPC number. Paystack confirms the account name and number match at the bank. Staff review and mark the account Active. Only then can shooters pay here.</p>
      </article>
    </div>
  </section>

  <section class="slide" data-notes="Our cut on match entry fees is zero today. Say that first. Paystack’s rates are theirs, published for South Africa, and they add 15 percent VAT on the fee. The club bears that fee: it comes off the settlement, not off the shooter. Use their R1 000 example. Do not invent a different rate. If Paystack changes the page, these numbers change with it.">
    <p class="eyebrow">Fees</p>
    <h2>We take 0%. Paystack takes its own fee.</h2>
    <div class="grid grid-2">
      <div>
        <div class="facts">
          <div class="fact"><span>Local card</span><p>2.9% + R1, excluding VAT. The R1 is waived under R10.</p></div>
          <div class="fact"><span>EFT</span><p>Capitec Pay and Ozow: 2%, no flat fee, excluding VAT.</p></div>
          <div class="fact"><span>Foreign</span><p>3.1% + R1, excluding VAT. Settled in rand.</p></div>
          <div class="fact"><span>Payout</span><p>Free. Paystack pays the bank two working days after the payment.</p></div>
        </div>
      </div>
      <article class="card">
        <span class="num">R1 000 local card</span>
        <h3>R34.50 to Paystack</h3>
        <p>2.9% + R1 is R30. VAT at 15% on that fee is R4.50. Our platform cut is R0. The club is settled R965.50. The fee comes off the club, not off the shooter.</p>
      </article>
    </div>
    <p class="lede" style="margin-top:18px;font-size:16px">These are Paystack’s published South Africa rates at paystack.com/za/pricing. The fee on a real payment is the amount Paystack reports on that transaction. We will email the desk before our 0% cut changes.</p>
  </section>

  <section class="slide" data-notes="Two ways to reconcile. Online payments get a reference we generate, stored on the entry and the payment, so it can be matched to Paystack. If they want the reference on the bank statement to be one they chose, they write it themselves: payment instructions on the match, EFT instructions on the club, and the reference field when they mark an invoice paid.">
    <p class="eyebrow">Reconcile</p>
    <h2>Use our reference, or write your own.</h2>
    <div class="grid grid-2">
      <article class="card">
        <span class="num">Online</span>
        <h3>We generate it</h3>
        <p>Each Paystack entry gets a reference. We store it on the entry and on the payment, so you can match the settlement in Paystack.</p>
      </article>
      <article class="card">
        <span class="num">Your books</span>
        <h3>You write it</h3>
        @if ($audience === 'clubs')
          <p>On a match, write the reference in Payment instructions for entrants, with the bank details and the closing date. On a membership, write it in the club’s EFT instructions. When you mark an invoice paid, type that same reference.</p>
        @else
          <p>Write the reference in Payment instructions for entrants, with the bank details and the closing date. The captain gets that text with the entry confirmation. On a club subscription, membership EFT instructions and the reference you type when you mark an invoice paid work the same way.</p>
        @endif
      </article>
    </div>
  </section>

  <section class="slide slide--scroll" data-notes="This is the full payout terms, version on the live page, not a summary. Scroll it. The version they accept is stored on the payout account.">
    <p class="eyebrow">Payout terms</p>
    <h2>The full payout terms. Version {{ config('paystack.terms_version') }}.</h2>
    <div class="legal">
      @include('public.static.partials.payout-terms-body')
    </div>
  </section>

  <section class="slide slide--scroll" data-notes="This is the full Terms of Use, last updated 25 November 2026. Do not paraphrase. Scroll. Privacy is the separate POPIA notice, linked from section 2 and section 15.">
    <p class="eyebrow">Terms of use</p>
    <h2>The full terms. Last updated 25 November 2026.</h2>
    <div class="legal">
      @include('public.static.partials.terms-body')
    </div>
  </section>
