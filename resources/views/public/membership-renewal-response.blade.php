<x-layouts.public
    :title="'Renew your ' . $member->organisation->name . ' membership'"
    :description="'Renew or cancel your ' . $member->organisation->name . ' membership on shootingsports.co.za.'"
    :robots="'noindex, nofollow'"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Membership renewal</p>
                <h1>{{ $member->organisation->name }}</h1>
                <p>
                    Hi {{ $member->first_name }} — your membership
                    @if ($member->expires_at)
                        expires on <strong>{{ $member->expires_at->format('j F Y') }}</strong>.
                    @else
                        is up for renewal.
                    @endif
                </p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose">
                @if (session('status'))
                    <div class="banner" role="status">{{ session('status') }}</div>
                @endif

                <h2>What would you like to do?</h2>

                <div class="renewal-actions">
                    <article class="renewal-card">
                        <h3>Renew my membership</h3>

                        @if ($invoice)
                            <p>
                                {{ $invoice->period_start?->format('j M Y') }}
                                &ndash; {{ $invoice->period_end?->format('j M Y') }}
                                &middot; <strong>R{{ number_format($invoice->amount_cents / 100, 2) }}</strong>
                            </p>

                            @if ($onlinePayEnabled)
                                <x-paystack-test-notice />
                                <form method="POST" action="{{ $renewUrl }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" data-test="renew-paystack">
                                        Pay now with Paystack
                                    </button>
                                </form>
                                <p class="muted">
                                    Payment settles straight to {{ $member->organisation->name }}&rsquo;s bank.
                                    Paystack takes its own fee off that settlement.
                                </p>
                            @else
                                <p>Your club takes payment by EFT. The reminder email has their banking details and reference.</p>
                            @endif
                        @else
                            <p>
                                Your club has not issued the next renewal invoice yet.
                                Reply to the reminder email and the secretary will see it.
                            </p>
                        @endif
                    </article>

                    <article class="renewal-card">
                        <h3>Not this year</h3>
                        <p>
                            Tell the club you're resigning. We'll mark you Resigned,
                            void any open invoice, and the secretary will see the change.
                        </p>
                        <form method="POST" action="{{ $resignUrl }}" onsubmit="return confirm('Resign from {{ $member->organisation->name }}? This cannot be undone from this page.');">
                            @csrf
                            <button type="submit" class="btn btn-ghost" data-test="resign-member">
                                Not renewing — resign me
                            </button>
                        </form>
                    </article>
                </div>

                <p class="muted" style="margin-top:32px">
                    Wrong person? Close this tab — nothing happens until you click a button.
                </p>
            </div>
        </section>
    </main>
</x-layouts.public>
