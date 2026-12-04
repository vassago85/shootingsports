<x-layouts.public title="Payout terms" description="How entry fees collected on shootingsports.co.za settle to your club's bank account via Paystack.">
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Legal</p>
                <h1>Payout terms</h1>
                <p>Version: <code>{{ $termsVersion }}</code>. Questions: <a href="mailto:hello@shootingsports.co.za">hello@shootingsports.co.za</a>.</p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose">
                @include('public.static.partials.payout-terms-body')
            </div>
        </section>
    </main>
</x-layouts.public>
