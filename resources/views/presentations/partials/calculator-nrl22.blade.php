{{--
    What a NRL22 match leaves the Match Director. Fees are fixed at
    R300 (member) and R350 (non-member) — the Match Director only
    supplies the two headcounts. Math runs client-side against
    window.SSPricing so a change in PresentationPricing is picked up
    without touching this file.
--}}
<div class="calc" data-calc="nrl22" aria-label="NRL22 match calculator">
  <div class="calc-inputs">
    <label>
      <span>Member entries (R{{ \App\Support\PresentationPricing::nrl22MemberFeeRand() }} each)</span>
      <div class="slider-row">
        <input type="range" min="0" max="80" step="1" value="0" data-slider-for="memberEntries" aria-label="Member entries (drag to adjust)">
        <input type="number" min="0" step="1" value="0" data-field="memberEntries" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Non-member entries (R{{ \App\Support\PresentationPricing::nrl22NonMemberFeeRand() }} each)</span>
      <div class="slider-row">
        <input type="range" min="0" max="80" step="1" value="0" data-slider-for="nonMemberEntries" aria-label="Non-member entries (drag to adjust)">
        <input type="number" min="0" step="1" value="0" data-field="nonMemberEntries" inputmode="numeric">
      </div>
    </label>
    <button type="button" class="calc-reset">Reset</button>
  </div>
  <div class="calc-results" aria-live="polite">
    <div class="calc-row"><span>Member entry revenue</span><b data-out="memberRevenue">—</b></div>
    <div class="calc-row"><span>Non-member entry revenue</span><b data-out="nonMemberRevenue">—</b></div>
    <div class="calc-row"><span>Total entry revenue</span><b data-out="totalRevenue">—</b></div>
    <div class="calc-row"><span>ShootingSports (R{{ \App\Support\PresentationPricing::nrl22TransactionRand() }} per paid transaction)</span><b data-out="platform">—</b></div>
    <div class="calc-row"><span>Estimated Paystack processing fees</span><b data-out="paystack">—</b></div>
    <div class="calc-row calc-row--headline"><span>Remaining for the Match Director</span><b data-out="remaining">—</b></div>
    <p class="calc-note">Illustrative. One payment per entry at Paystack's published South Africa local-card rate, excluding VAT. Excludes the match's other expenses. The same R{{ \App\Support\PresentationPricing::nrl22TransactionRand() }} applies to a membership payment.</p>
  </div>
</div>
