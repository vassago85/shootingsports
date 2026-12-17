{{--
    Free listing / Event unlock / Club subscription comparison. The
    entitlement rows are grouped by audience so a reader can scan
    sideways rather than hunting. Every row has been cross-checked
    against config/club-plans.php and config/platform-fees.php.
--}}
<div class="compare-scroll" tabindex="0" role="region" aria-label="Plan comparison">
<table class="compare">
  <thead>
    <tr>
      <th scope="col"><span class="compare-corner">Feature</span></th>
      <th scope="col">Free listing</th>
      <th scope="col">Event unlock</th>
      <th scope="col">Club subscription</th>
    </tr>
  </thead>
  <tbody>
    <tr class="price-row">
      <th scope="row">Price</th>
      <td>Free</td>
      <td>{{ \App\Support\PresentationPricing::formatRandWhole(\App\Support\PresentationPricing::eventUnlockRand()) }} / event</td>
      <td>{{ \App\Support\PresentationPricing::formatRandWhole(\App\Support\PresentationPricing::clubMonthlyRand()) }} / month</td>
    </tr>
    <tr>
      <th scope="row">National calendar listing</th>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Public club or event page</th>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Link to your own entry form</th>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Integrated paid entries on ShootingSports</th>
      <td class="no">No</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Direct Paystack settlement to your bank</th>
      <td class="no">No</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">On-site entries on match day</th>
      <td class="no">No</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">DeadCenter admin &amp; support</th>
      <td class="no">No</td>
      <td class="partial">Optional {{ \App\Support\PresentationPricing::formatRandWhole(\App\Support\PresentationPricing::deadcenterSupportRand()) }} / event</td>
      <td class="partial">Optional {{ \App\Support\PresentationPricing::formatRandWhole(\App\Support\PresentationPricing::deadcenterSupportRand()) }} / event</td>
    </tr>
    <tr>
      <th scope="row">Results CSV upload and director-confirmed log</th>
      <td class="no">No</td>
      <td class="yes">Yes</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Membership register and categories</th>
      <td class="no">No</td>
      <td class="no">No</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Renewal invoicing and reminders</th>
      <td class="no">No</td>
      <td class="no">No</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Guest day register</th>
      <td class="no">No</td>
      <td class="no">No</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Club reports and CSV exports</th>
      <td class="no">No</td>
      <td class="no">No</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">Calendar embed on your own website</th>
      <td class="no">No</td>
      <td class="no">No</td>
      <td class="yes">Yes</td>
    </tr>
    <tr>
      <th scope="row">ShootingSports transaction commission</th>
      <td class="yes">0%</td>
      <td class="yes">0%</td>
      <td class="yes">0%</td>
    </tr>
    <tr>
      <th scope="row">Paystack processing fee (local card, excl. VAT)</th>
      <td>Not applicable</td>
      <td>{{ \App\Support\PresentationPricing::paystackFeePercent() }}% + R{{ (int) \App\Support\PresentationPricing::paystackFlatRand() }}</td>
      <td>{{ \App\Support\PresentationPricing::paystackFeePercent() }}% + R{{ (int) \App\Support\PresentationPricing::paystackFlatRand() }}</td>
    </tr>
  </tbody>
</table>
</div>
<p class="fine">Entitlements verified against <code>config/club-plans.php</code> and <code>config/platform-fees.php</code>. Paystack rates are published at <a href="https://paystack.com/za/pricing" rel="noopener">paystack.com/za/pricing</a> and may change independently of ShootingSports.</p>
