<x-layouts.public
    title="Partner integration — Shooting Sports"
    description="Take card payments on shootingsports.co.za on behalf of your website. HMAC-signed server-to-server integration guide for partner engineers."
    :canonical="url('/partners/integration')"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Partner integration</p>
                <h1>Partner payments</h1>
                <p>
                    Take card payments on <code>shootingsports.co.za</code> on behalf of your website.
                    The payment is made on a Shooting Sports pay page, Paystack splits it straight into
                    your organisation's subaccount, and we POST a signed notification back to your site
                    so you can settle the matching record on your end.
                </p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose partner-docs">
                {!! $bodyHtml !!}
            </div>
        </section>
    </main>
</x-layouts.public>
