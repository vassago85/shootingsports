@if (\App\Support\PaystackSettings::isTestMode())
    <p class="pending-banner" role="note" data-test="paystack-test-mode">
        <b>Test mode.</b> Payments are in test mode. No real money is charged, and only Paystack test cards work.
    </p>
@endif
