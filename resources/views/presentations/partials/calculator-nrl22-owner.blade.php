{{--
    What a year of NRL22 memberships leaves NRL22. The owner drags
    two inputs — paid memberships and the annual fee — and the maths
    runs client-side against window.SSPricing so a change in
    PresentationPricing is picked up here without touching this file.

    The fee default opens at nrl22IllustrativeMembershipRand() so the
    owner always has a sensible starting point, but NRL22 sets their
    own fee from the dashboard and this calculator honours that.
--}}
<div class="calc" data-calc="nrl22-owner" aria-label="NRL22 membership calculator">
  <div class="calc-inputs">
    <label>
      <span>Annual membership fee (per member)</span>
      <div class="slider-row">
        <input type="range" min="0" max="1200" step="25" value="{{ \App\Support\PresentationPricing::nrl22IllustrativeMembershipRand() }}" data-slider-for="membershipFee" aria-label="Annual membership fee (drag to adjust)">
        <input type="number" min="0" step="25" value="{{ \App\Support\PresentationPricing::nrl22IllustrativeMembershipRand() }}" data-field="membershipFee" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Paid memberships for the year</span>
      <div class="slider-row">
        <input type="range" min="0" max="800" step="10" value="150" data-slider-for="members" aria-label="Paid memberships (drag to adjust)">
        <input type="number" min="0" step="1" value="150" data-field="members" inputmode="numeric">
      </div>
    </label>
    <button type="button" class="calc-reset">Reset</button>
  </div>
  <div class="calc-results" aria-live="polite">
    <div class="calc-row"><span>Total membership revenue</span><b data-out="revenue">—</b></div>
    <div class="calc-row"><span>ShootingSports ({{ rtrim(rtrim(number_format(\App\Support\PresentationPricing::nrl22MembershipFeePercent(), 1), '0'), '.') }}% of the fee)</span><b data-out="platform">—</b></div>
    <div class="calc-row"><span>Estimated Paystack processing fees</span><b data-out="paystack">—</b></div>
    <div class="calc-row calc-row--headline"><span>Remaining for NRL22</span><b data-out="remaining">—</b></div>
    <p class="calc-note">Illustrative. One card payment per member at Paystack's published South Africa local-card rate, excluding VAT. Assumes every membership is paid online; an EFT membership moves the Paystack line to zero on that payment.</p>
  </div>
</div>
