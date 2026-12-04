{{--
    Where an entry fee actually goes. Three vertical cards —
    Participant → Paystack → Club bank account — with arrow nodes
    between them and a footer row that pins "0% to ShootingSports"
    on every rendering. Audience is passed so the wording stays
    appropriate to the audience (member / shooter for a club deck,
    participant / entrant for an organiser deck).
--}}
@php
    $payer = ($audience ?? 'clubs') === 'clubs' ? 'Shooter or member' : 'Participant';
    $payerCopy = ($audience ?? 'clubs') === 'clubs'
        ? 'Pays their entry fee or membership on the match page.'
        : 'Pays their entry fee on the match page.';
    $destination = ($audience ?? 'clubs') === 'clubs' ? 'Your club bank account' : 'Your bank account';
@endphp

<section class="slide" data-notes="This is the picture of where the money actually goes. Three cards, two arrows, zero platform commission. The shooter pays on the match page; Paystack processes it and keeps their fee; the rest settles straight to the organiser's registered bank account. We never hold the money.">
  <p class="eyebrow">Payment flow</p>
  <h2>Your money stays yours.</h2>
  <p class="lede">An entry fee paid on ShootingSports settles straight through Paystack to your club's own bank account. We are not a middleman that takes the money and forwards it.</p>

  <div class="flow">
    <div class="flow-step">
      <x-ss-icon name="users" size="flow" />
      <h3>{{ $payer }}</h3>
      <p>{{ $payerCopy }}</p>
    </div>
    <div class="flow-arrow"><x-ss-icon name="arrow-down" size="flow" /></div>
    <div class="flow-step">
      <x-ss-icon name="credit-card" size="flow" />
      <h3>Paystack</h3>
      <p>Processes the payment and deducts the local-card fee (2.9% + R1, excluding VAT).</p>
    </div>
    <div class="flow-arrow"><x-ss-icon name="arrow-down" size="flow" /></div>
    <div class="flow-step">
      <x-ss-icon name="building-library" size="flow" />
      <h3>{{ $destination }}</h3>
      <p>Direct settlement to the bank account on your registered payout record.</p>
    </div>

    <div class="flow-footer">
      <span>ShootingSports transaction commission</span>
      <b>0%</b>
    </div>
  </div>

  <p class="fine">Paystack settles on their standard South Africa cycle. Payouts only run once staff mark your payout account Active.</p>
</section>
