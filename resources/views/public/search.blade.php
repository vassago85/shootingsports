@php
    use Illuminate\Support\Str;

    $pageTitle = $query === '' ? 'Search' : 'Search: '.$query;
@endphp
<x-layouts.public :title="$pageTitle" robots="noindex, nofollow">
    <main id="main" class="dir-page">
        <div class="wrap">
            <x-dir-hero page="search" kicker="Search" title="Search Shooting Sports" alt="Hands typing a search on a laptop" position="center 42%">
                Find clubs, ranges, upcoming matches, suppliers and sports in one place.
            </x-dir-hero>

            <form class="dir-filters" method="get" action="{{ route('search') }}" role="search">
                <label class="dir-field">
                    <span>Search</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $query }}"
                        placeholder="Search clubs, ranges, events, sports..."
                        autofocus
                        maxlength="120"
                        aria-label="Search the site"
                    >
                </label>
                <button class="btn dir-filter" type="submit">Search</button>
            </form>

            @if ($tokens === [])
                <p class="dir-count">Type a name, place or sport above.</p>
            @elseif ($totalResults === 0)
                <div class="empty">
                    <p><strong>Nothing matched &ldquo;{{ $query }}&rdquo;.</strong></p>
                    <p>
                        Try a shorter search, or browse the directories directly:
                        <a href="{{ route('clubs.index') }}">Clubs</a> &middot;
                        <a href="{{ route('ranges.index') }}">Ranges</a> &middot;
                        <a href="{{ route('calendar') }}">Events</a> &middot;
                        <a href="{{ route('suppliers.index') }}">Suppliers</a>.
                    </p>
                </div>
            @else
                <p class="dir-count">
                    <strong>{{ $totalResults }} {{ Str::plural('result', $totalResults) }}</strong> for &ldquo;{{ $query }}&rdquo;
                </p>

                @if ($groups['events']->isNotEmpty())
                    <section class="search-group" aria-labelledby="search-events">
                        <h2 id="search-events">Upcoming events</h2>
                        <ul class="search-list">
                            @foreach ($groups['events'] as $event)
                                <li>
                                    <a href="{{ route('events.show', $event->slug) }}">
                                        <strong>{{ $event->title }}</strong>
                                    </a>
                                    <p class="meta">
                                        {{ $event->starts_at?->timezone(config('app.timezone'))->format('j M Y') }}
                                        @if ($event->hostOrganisation)
                                            &middot; {{ $event->hostOrganisation->name }}
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($groups['clubs']->isNotEmpty())
                    <section class="search-group" aria-labelledby="search-clubs">
                        <h2 id="search-clubs">Clubs &amp; associations</h2>
                        <ul class="search-list">
                            @foreach ($groups['clubs'] as $club)
                                @php
                                    $href = $club->isFederationListing()
                                        ? route('federations.show', $club->slug)
                                        : route('clubs.show', $club->slug);
                                @endphp
                                <li>
                                    <a href="{{ $href }}"><strong>{{ $club->name }}</strong></a>
                                    @if ($club->town || $club->province)
                                        <p class="meta">
                                            {{ collect([$club->town, $club->province?->getLabel()])->filter()->implode(' · ') }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($groups['ranges']->isNotEmpty())
                    <section class="search-group" aria-labelledby="search-ranges">
                        <h2 id="search-ranges">Ranges</h2>
                        <ul class="search-list">
                            @foreach ($groups['ranges'] as $range)
                                <li>
                                    <a href="{{ route('ranges.show', $range->slug) }}"><strong>{{ $range->name }}</strong></a>
                                    @if ($range->town || $range->province)
                                        <p class="meta">
                                            {{ collect([$range->town, $range->province?->getLabel()])->filter()->implode(' · ') }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($groups['suppliers']->isNotEmpty())
                    <section class="search-group" aria-labelledby="search-suppliers">
                        <h2 id="search-suppliers">Suppliers</h2>
                        <ul class="search-list">
                            @foreach ($groups['suppliers'] as $supplier)
                                <li>
                                    <a href="{{ route('suppliers.show', $supplier->slug) }}"><strong>{{ $supplier->name }}</strong></a>
                                    <p class="meta">
                                        {{ collect([$supplier->category?->getLabel(), $supplier->town, $supplier->province?->getLabel()])->filter()->implode(' · ') }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($groups['disciplines']->isNotEmpty())
                    <section class="search-group" aria-labelledby="search-sports">
                        <h2 id="search-sports">Sports</h2>
                        <ul class="search-list">
                            @foreach ($groups['disciplines'] as $discipline)
                                <li>
                                    <a href="{{ route('disciplines.show', $discipline->slug) }}"><strong>{{ $discipline->name }}</strong></a>
                                    @if ($discipline->short_blurb)
                                        <p class="meta">{{ Str::limit($discipline->short_blurb, 160) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endif
        </div>
    </main>
</x-layouts.public>
