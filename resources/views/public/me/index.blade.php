<x-layouts.public
    title="My home"
    description="Your shooter dashboard: next matches, log, memberships, and the Manage area for any clubs, shops, ranges, or media you work with."
    robots="noindex, nofollow"
>
    @php
        $planClass = $onTrial ? 'trial' : ($planIsPro ? 'pro' : '');
        $hasCapabilities = $capabilityCards !== [];
        $showUpsell = ! $planIsPro && ! $onTrial;
    @endphp
    <main id="main">
        <section class="page-hero me-hero">
            <div class="wrap">
                <p class="label">My home</p>
                <h1>{{ $user->name }}</h1>
                <div class="me-hero-row">
                    <span class="me-plan {{ $planClass }}" data-test="plan-pill">{{ $planPill }}</span>
                </div>
            </div>
        </section>

        <x-me-subnav current="home" />

        <section class="me-section">
            <div class="wrap me-layout">
                @if ($hasCapabilities)
                    <section class="me-col-8" aria-labelledby="me-manage-heading">
                        <div class="me-section-head">
                            <h2 class="me-section-title" id="me-manage-heading">Manage</h2>
                        </div>

                        <div class="me-grid me-grid-2">
                            @foreach ($capabilityCards as $card)
                                <article class="me-card" data-test="capability-card" data-kind="{{ $card['kind'] }}">
                                    <p class="me-card-kind">{{ $card['kind'] }}</p>
                                    <h3>{{ $card['title'] }}</h3>
                                    <p class="muted">{{ $card['summary'] }}</p>
                                    @if (! empty($card['items']))
                                        <ul class="me-card-items">
                                            @foreach (array_slice($card['items'], 0, 3) as $item)
                                                <li><a href="{{ $item['url'] }}">{{ $item['name'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <div class="me-card-foot">
                                        <a class="btn" href="{{ $card['primary_action']['url'] }}">{{ $card['primary_action']['label'] }}</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="{{ $hasCapabilities ? 'me-col-4' : 'me-col-12' }}">
                    <section class="me-panel" aria-labelledby="me-saved-heading">
                        <div class="me-section-head">
                            <h2 class="me-section-title" id="me-saved-heading">Saved matches</h2>
                            <a href="{{ route('my-calendar') }}">{{ $upcomingSavedCount }} upcoming</a>
                        </div>

                        @if ($nextSavedEvents->isNotEmpty())
                            <ul class="me-saved-list" aria-label="Next saved matches">
                                @foreach ($nextSavedEvents as $event)
                                    <li>
                                        <time datetime="{{ $event->starts_at->toIso8601String() }}">
                                            {{ $event->starts_at->format('j M') }}
                                        </time>
                                        <div>
                                            <a class="me-saved-title" href="{{ $event->publicUrl() }}">{{ $event->title }}</a>
                                            @if ($event->venue)
                                                <div class="me-saved-venue">{{ $event->venue->name }}{{ $event->venue->town ? ' · '.$event->venue->town : '' }}</div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <p><a href="{{ route('my-calendar') }}">Open my calendar</a></p>
                        @else
                            <div class="empty" data-test="saved-empty">
                                <p>Nothing saved yet. Open the calendar and save a match.</p>
                                <a class="btn ghost" href="{{ route('calendar') }}">Open the calendar</a>
                            </div>
                        @endif
                    </section>

                    @if ($showUpsell)
                        <section class="me-upsell" aria-labelledby="me-upsell-heading">
                            <p class="label">Pro</p>
                            @if ($proSalesOpen)
                                <h2 id="me-upsell-heading">Go Pro</h2>
                                <p>
                                    Pro lifts the Free plan limits.
                                    @if (\App\Livewire\Upgrade::annualIsOffered())
                                        {{ config('plans.pricing.monthly.display') }} or {{ config('plans.pricing.annual.display') }}.
                                    @else
                                        {{ config('plans.pricing.monthly.display') }}.
                                    @endif
                                </p>
                                <x-pro-features :features="$proFeatures" />
                                <a class="btn" href="{{ route('upgrade') }}">Upgrade to Pro</a>
                            @else
                                <h2 id="me-upsell-heading">Pro is coming</h2>
                                <p>Pro lifts the Free plan limits. Join the waitlist to hear first when it opens.</p>
                                <x-pro-features :features="$proFeatures" />
                                <a class="btn" href="{{ route('upgrade') }}">Join the waitlist</a>
                            @endif
                        </section>
                    @else
                        <section class="me-panel" aria-labelledby="me-pro-heading" data-test="pro-owned-panel">
                            <h2 class="me-panel-title" id="me-pro-heading">{{ $onTrial ? 'Your Pro trial includes' : 'Your Pro features' }}</h2>
                            <x-pro-features :features="$proFeatures" owned />
                            <p><a href="{{ route('me.settings') }}#plan">Manage your plan</a></p>
                        </section>
                    @endif
                </div>
            </div>
        </section>

        <section class="me-section" aria-labelledby="me-shooting-heading">
            <div class="wrap">
                <div class="me-section-head">
                    <h2 class="me-section-title" id="me-shooting-heading">Shooting</h2>
                </div>

                <div class="me-grid">
                    <a class="me-card is-link" href="{{ route('my-log') }}">
                        <h3>My log</h3>
                        <p class="muted">
                            {{ $logCount }}@if ($logLimit !== null)/{{ $logLimit }}@endif logged
                            @if ($logLimit !== null && $logCount >= $logLimit)
                                · Limit reached <x-pro-badge />
                            @endif
                        </p>
                    </a>

                    <a class="me-card is-link" href="{{ route('my-library') }}">
                        <h3>My library</h3>
                        <p class="muted">
                            @if ($savedMagazineCount === 0)
                                Nothing saved yet
                            @else
                                {{ $savedMagazineCount }} saved
                            @endif
                        </p>
                    </a>

                    <a class="me-card is-link" href="{{ route('my-memberships') }}">
                        <h3>My memberships</h3>
                        <p class="muted">Club memberships, invoices, payments</p>
                    </a>
                </div>
            </div>
        </section>

        @if ($user->isPro() && ($user->hasDedicatedTracker() || $user->dedicated_body !== null))
            <section class="me-section">
                <div class="wrap">
                    <x-dedicated-progress :user="$user" />
                </div>
            </section>
        @endif
    </main>
</x-layouts.public>
