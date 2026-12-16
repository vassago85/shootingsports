<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">{{ $organisation->type->getLabel() }} · Results</p>
                <div class="hero-row">
                    @if ($organisation->logoUrl())
                        <img class="hero-logo" src="{{ $organisation->logoUrl() }}" alt="{{ $organisation->name }} logo" width="96" height="96">
                    @endif
                    <div>
                        <h1>{{ $organisation->name }}</h1>
                        <p>Results from matches hosted by {{ $organisation->name }}, newest first.</p>
                    </div>
                </div>
                <p style="margin-top:12px">
                    <a class="label" href="{{ route('federations.show', $organisation->slug) }}" style="text-decoration:none;border-bottom:1px solid var(--brass)">← Back to federation page</a>
                </p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:860px">
                @if ($byEvent->isEmpty())
                    <p class="empty">No results have been published for this federation yet.</p>
                @else
                    @foreach ($byEvent as $block)
                        @php
                            $event = $block['event'];
                        @endphp
                        <article style="margin-bottom:40px">
                            <div style="padding-bottom:12px;border-bottom:1px solid var(--line)">
                                <p class="label" style="margin:0 0 4px">{{ \App\Support\EventDate::fact($event->starts_at, $event->ends_at) }}</p>
                                <h2 style="margin:0">
                                    <a href="{{ route('events.results', $event->slug) }}">{{ $event->title }}</a>
                                </h2>
                            </div>
                            @include('public.partials.results-grouped', ['grouped' => $block['grouped']])
                        </article>
                    @endforeach

                    <div style="margin-top:32px">
                        {{ $paginator->links() }}
                    </div>
                @endif
            </div>
        </section>
    </main>
</x-layouts.public>
