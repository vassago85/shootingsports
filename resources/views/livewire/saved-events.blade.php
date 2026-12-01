<div>
    <main id="main">
        <section class="page-hero">
            <div class="wrap" style="max-width:820px">
                <p class="label">Account</p>
                <h1>Saved events</h1>
                <p class="lede">Every match you have saved, soonest first. Changes to a saved event go to your inbox.</p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:820px">
                <div class="saved-alert-row" role="group" aria-labelledby="saved-alert-label">
                    <div>
                        <b id="saved-alert-label">Email me when a saved event changes</b>
                        <p class="meta">
                            One alert per change. Date, time, venue or cancellation only — no
                            description edits.
                        </p>
                    </div>
                    <label class="saved-alert-toggle">
                        <input
                            type="checkbox"
                            wire:click="toggleChangeAlerts"
                            @checked($changeAlertsEnabled)
                            wire:loading.attr="disabled"
                        >
                        <span>{{ $changeAlertsEnabled ? 'On' : 'Off' }}</span>
                    </label>
                </div>

                @forelse ($events as $event)
                    <x-match-row :event="$event" wire:key="saved-event-{{ $event->id }}" />
                @empty
                    <div class="empty-state" role="status">
                        <p class="empty">Nothing saved yet.</p>
                        <p class="empty-actions">
                            <a class="btn ghost" href="{{ route('calendar') }}">Open the calendar</a>
                        </p>
                    </div>
                @endforelse
            </div>
        </section>
    </main>
</div>
