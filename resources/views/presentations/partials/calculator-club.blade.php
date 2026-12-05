{{--
    Interactive club-cost calculator. Mounted on the "What does it cost
    your club in practice?" slide. All math runs client-side against
    window.SSPricing so a change to config/club-plans.php is picked up
    without touching this file. Defaults match the worked example
    quoted in the brief: 100 members × R600 + 6 matches × 40 × R450.
--}}
<div class="calc" data-calc="club" aria-label="Club cost calculator">
  <div class="calc-inputs">
    <label>
      <span>Members</span>
      <div class="slider-row">
        <input type="range" min="0" max="300" step="5" value="100" data-slider-for="members" aria-label="Members (drag to adjust)">
        <input type="number" min="0" step="1" value="100" data-field="members" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Annual membership fee (R)</span>
      <div class="slider-row">
        <input type="range" min="0" max="1500" step="25" value="600" data-slider-for="memberFee" aria-label="Annual membership fee (drag to adjust)">
        <input type="number" min="0" step="10" value="600" data-field="memberFee" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Matches per year</span>
      <div class="slider-row">
        <input type="range" min="0" max="12" step="1" value="6" data-slider-for="matches" aria-label="Matches per year (drag to adjust)">
        <input type="number" min="0" step="1" value="6" data-field="matches" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Average entries per match</span>
      <div class="slider-row">
        <input type="range" min="0" max="120" step="5" value="40" data-slider-for="entries" aria-label="Average entries per match (drag to adjust)">
        <input type="number" min="0" step="1" value="40" data-field="entries" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Average match entry fee (R)</span>
      <div class="slider-row">
        <input type="range" min="0" max="1000" step="25" value="450" data-slider-for="entryFee" aria-label="Average match entry fee (drag to adjust)">
        <input type="number" min="0" step="10" value="450" data-field="entryFee" inputmode="numeric">
      </div>
    </label>
    <button type="button" class="calc-reset">Reset to example</button>
  </div>
  <div class="calc-results" aria-live="polite">
    <div class="calc-row"><span>Annual membership revenue</span><b data-out="membershipRevenue">—</b></div>
    <div class="calc-row"><span>Annual match revenue</span><b data-out="matchRevenue">—</b></div>
    <div class="calc-row"><span>Combined annual revenue</span><b data-out="totalRevenue">—</b></div>
    <div class="calc-row"><span>ShootingSports annual subscription</span><b data-out="subscription">—</b></div>
    <div class="calc-row"><span>ShootingSports transaction commission</span><b data-out="commission">—</b></div>
    <div class="calc-row"><span>Estimated Paystack processing fees</span><b data-out="paystack">—</b></div>
    <div class="calc-row"><span>Total platform and processing costs</span><b data-out="totalCosts">—</b></div>
    <div class="calc-row calc-row--headline"><span>Remaining club revenue</span><b data-out="remaining">—</b></div>
    <div class="calc-row"><span>Subscription cost spread across members</span><b data-out="perMember">—</b></div>
    <p class="calc-note">Illustrative only. Assumes one payment per member and one payment per match entry at Paystack's published South Africa local-card rate, excluding VAT. Excludes other club operating expenses, refunds, taxes and any additional payment charges.</p>
  </div>
</div>
