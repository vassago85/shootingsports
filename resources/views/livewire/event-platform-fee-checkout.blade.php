<div>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Event once-off fee</p>
                <h1>{{ $event->title }}</h1>
                <p>Unlock Paystack and on-site registration for this one event without taking out the full Club subscription.</p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:720px">
                @if (session('status'))
                    <div class="empty" style="border-color:var(--brass);margin-bottom:18px">{{ session('status') }}</div>
                @endif

                @if ($event->hasPlatformFeePaid())
                    <div class="empty">
                        <p><b>This event is unlocked.</b></p>
                        <p style="margin-top:8px">On-site registration is open for this match.</p>
                        <p style="margin-top:14px"><a class="btn" href="{{ $event->publicUrl() }}">Back to the match</a></p>
                    </div>
                @elseif (! $ready)
                    <div class="empty">
                        <p><b>Once-off event fees are not open yet.</b></p>
                        <p style="margin-top:8px">We will email the organiser when this is available. In the meantime, the club subscription unlocks every event.</p>
                    </div>
                @else
                    <x-paystack-test-notice />
                    <p>
                        <b>{{ $pricing['display'] ?? '' }}</b>. {{ $pricing['summary'] ?? '' }}
                    </p>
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
