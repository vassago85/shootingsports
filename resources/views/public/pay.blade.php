@php
    use App\Enums\PartnerCheckoutStatus;
    $payee = $checkout->payeeOrganisation;
    $amountRands = number_format($checkout->amount_cents / 100, 2);
@endphp
<x-layouts.public
    :title="'Pay ' . $payee?->name"
    :description="'Secure card payment for ' . $payee?->name . ' via Shooting Sports.'"
    :robots="'noindex, nofollow'"
    :branded="false"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Pay by card</p>
                <h1>{{ $payee?->name ?? 'Partner payment' }}</h1>
                <p>{{ $checkout->description }}</p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose">
                @if ($status)
                    <div class="banner" role="status" data-test="pay-status">{{ $status }}</div>
                @endif

                <x-paystack-test-notice />

                <dl class="pay-summary" data-test="pay-summary">
                    <div>
                        <dt>Amount</dt>
                        <dd><strong>R{{ $amountRands }}</strong></dd>
                    </div>
                    <div>
                        <dt>Reference</dt>
                        <dd><code>{{ $checkout->partner_reference }}</code></dd>
                    </div>
                    @if (filled($checkout->customer_name))
                        <div>
                            <dt>Payer</dt>
                            <dd data-test="pay-payer">{{ $checkout->customer_name }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $maskedEmail }}</dd>
                    </div>
                </dl>

                @switch($checkout->status)
                    @case(PartnerCheckoutStatus::Pending)
                        <form method="POST" action="{{ route('pay.start', ['token' => $checkout->public_token]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary" data-test="pay-button">
                                Pay R{{ $amountRands }} by card
                            </button>
                        </form>
                        <p class="muted" style="margin-top:12px">
                            This payment is processed by Shooting Sports via Paystack and paid out to
                            {{ $payee?->name ?? 'the club' }}. Shooting Sports does not take a fee.
                        </p>
                        <p>
                            <a href="{{ $returnUrl }}" data-test="pay-cancel">Cancel and go back</a>
                        </p>
                        @break

                    @case(PartnerCheckoutStatus::Paid)
                        <div class="banner banner-success" role="status" data-test="pay-receipt">
                            <h2>Payment received</h2>
                            <p>
                                Paid on
                                <strong>{{ $checkout->paid_at?->format('j F Y H:i') }}</strong>.
                                Reference <code>{{ $checkout->paystack_reference }}</code>.
                            </p>
                        </div>
                        <p>
                            <a href="{{ $returnUrl }}" class="btn btn-primary" data-test="pay-back">
                                Back to {{ $payee?->name ?? 'partner' }}
                            </a>
                        </p>
                        @break

                    @case(PartnerCheckoutStatus::Expired)
                    @case(PartnerCheckoutStatus::Failed)
                    @default
                        <div class="banner" role="status" data-test="pay-expired">
                            <p>This payment link has expired. Start a new payment from {{ $payee?->name ?? 'the partner site' }}.</p>
                        </div>
                        <p>
                            <a href="{{ $returnUrl }}" data-test="pay-back">Back to {{ $payee?->name ?? 'partner' }}</a>
                        </p>
                @endswitch
            </div>
        </section>
    </main>
</x-layouts.public>
