{{--
    Interactive event-cost calculator for the once-off R1 000 unlock.
    Defaults match the brief's worked example: 100 participants × R650.
    All math runs client-side against window.SSPricing.
--}}
<div class="calc" data-calc="event" aria-label="Event cost calculator">
  <div class="calc-inputs">
    <label>
      <span>Participants</span>
      <div class="slider-row">
        <input type="range" min="0" max="300" step="5" value="100" data-slider-for="participants" aria-label="Participants (drag to adjust)">
        <input type="number" min="0" step="1" value="100" data-field="participants" inputmode="numeric">
      </div>
    </label>
    <label>
      <span>Entry fee (R)</span>
      <div class="slider-row">
        <input type="range" min="0" max="1500" step="25" value="650" data-slider-for="entryFee" aria-label="Entry fee (drag to adjust)">
        <input type="number" min="0" step="10" value="650" data-field="entryFee" inputmode="numeric">
      </div>
    </label>
    <button type="button" class="calc-reset">Reset to example</button>
  </div>
  <div class="calc-results" aria-live="polite">
    <div class="calc-row"><span>Total entry revenue</span><b data-out="totalRevenue">—</b></div>
    <div class="calc-row"><span>Once-off event unlock</span><b data-out="unlock">—</b></div>
    <div class="calc-row"><span>ShootingSports transaction commission</span><b data-out="commission">—</b></div>
    <div class="calc-row"><span>Estimated Paystack processing fees</span><b data-out="paystack">—</b></div>
    <div class="calc-row"><span>Total software and processing costs</span><b data-out="totalCosts">—</b></div>
    <div class="calc-row calc-row--headline"><span>Remaining event revenue</span><b data-out="remaining">—</b></div>
    <div class="calc-row"><span>Unlock cost per participant</span><b data-out="perParticipant">—</b></div>
    <div class="calc-row"><span>Effective combined cost</span><b data-out="effectivePct">—</b></div>
    <div class="calc-row"><span>Event unlock alone</span><b data-out="unlockPct">—</b></div>
    <p class="calc-note">Illustrative only. Remaining revenue is not profit — it excludes your event's other expenses. Assumes one payment per participant at Paystack's published South Africa local-card rate, excluding VAT.</p>
  </div>
</div>
