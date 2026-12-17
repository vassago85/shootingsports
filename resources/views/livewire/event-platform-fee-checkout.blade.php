<div>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Event fee</p>
                <h1>{{ $event->title }}</h1>
                <p>{{ $intro }}</p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:720px">
                @if (session('status'))
                    <div class="empty" style="border-color:var(--brass);margin-bottom:18px">{{ session('status') }}</div>
                @endif

                @if (! $configured)
                    <div class="empty">
                        <p><b>Event fees are not open yet.</b></p>
                        <p style="margin-top:8px">We will email the organiser when this is available. In the meantime, the club subscription unlocks every event.</p>
                    </div>
                @elseif ($lines === [])
                    <div class="empty">
                        @if ($event->hasPlatformFeePaid() && $event->hasDeadcenterSupportPaid())
                            <p><b>This event is unlocked, and DeadCenter admin &amp; support is paid.</b></p>
                            <p style="margin-top:8px">On-site registration is open for this match.</p>
                        @elseif ($event->hasPlatformFeePaid())
                            <p><b>This event is unlocked.</b></p>
                            <p style="margin-top:8px">On-site registration is open for this match.</p>
                        @elseif ($event->hasDeadcenterSupportPaid())
                            <p><b>DeadCenter admin &amp; support is paid for this match.</b></p>
                        @else
                            <p><b>Nothing is due for this event.</b></p>
                            <p style="margin-top:8px">Leave DeadCenter admin and support off to score on paper.</p>
                        @endif
                        <p style="margin-top:14px"><a class="btn" href="{{ $event->publicUrl() }}">Back to the match</a></p>
                    </div>
                @else
                    <x-paystack-test-notice />
                    <ul style="margin:0;padding-left:1.1rem">
                        @foreach ($lines as $line)
                            <li>
                                @if ($line->code === 'deadcenter_support')
                                    {{ $line->label }} — {{ \App\Support\PresentationPricing::formatRandWhole($line->amountCents / 100) }}
                                @else
                                    {{ $line->label }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if (count($lines) > 1)
                        <p style="margin-top:14px">
                            <b>Total — {{ \App\Support\PresentationPricing::formatRandWhole($totalCents / 100) }}</b>
                        </p>
                    @endif
                    @if (filled($onceOffSummary))
                        <p style="margin-top:14px">{{ $onceOffSummary }}</p>
                    @endif
                    <p style="margin-top:14px">
                        <button
                            type="button"
                            class="btn"
                            wire:click="checkout"
                            wire:loading.attr="disabled"
                            wire:target="checkout"
                        >
                            <span wire:loading.remove wire:target="checkout">Continue to Paystack</span>
                            <span wire:loading wire:target="checkout">Contacting Paystack…</span>
                        </button>
                    </p>
                    <p style="margin-top:12px;color:var(--slate);font-size:13px">
                        Paystack processes the card. We never see your card number. The shooter entry fees are a separate charge.
                    </p>
                @endif
            </div>
        </section>
    </main>
</div>
