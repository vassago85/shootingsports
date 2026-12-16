<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :robots="$seo->robots"
>
    @php
        $host = $event->hostOrganisation;
        $venue = $event->venue;
        $hostUrl = $host
            ? ($host->isFederationListing()
                ? route('federations.show', $host->slug)
                : route('clubs.show', $host->slug))
            : null;
    @endphp
    <main id="main" class="match-page">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Results · {{ \App\Support\EventDate::headline($event->starts_at, $event->ends_at) }}</p>
                <h1>{{ $event->title }}</h1>
                @if ($host || $venue)
                    <p>
                        @if ($host)
                            @if ($hostUrl)<a href="{{ $hostUrl }}">{{ $host->name }}</a>@else{{ $host->name }}@endif
                        @endif
                        @if ($venue)
                            @if ($host) · @endif
                            <a href="{{ route('ranges.show', $venue->slug) }}">{{ $venue->name }}</a>
                        @endif
                    </p>
                @endif
                <p style="margin-top:12px">
                    <a class="label" href="{{ route('events.show', $event->slug) }}" style="text-decoration:none;border-bottom:1px solid var(--brass)">← Back to match details</a>
                </p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:860px">
                @include('public.partials.results-grouped', ['grouped' => $grouped])

                @if ($event->results->isNotEmpty())
                    <p class="meta" style="margin-top:24px;color:var(--slate);font-family:var(--f-mono);font-size:12px">
                        Results published by the match director. Report a correction below.
                    </p>
                @endif

                <x-report-correction type="event" :subject-id="$event->id" />
            </div>
        </section>
    </main>
</x-layouts.public>
