<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :robots="$seo->robots"
    :json-ld="$jsonLd"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">{{ $organisation->type->getLabel() }}</p>
                <div class="hero-row">
                    @if ($organisation->logoUrl())
                        <img class="hero-logo" src="{{ $organisation->logoUrl() }}" alt="{{ $organisation->name }} logo" width="96" height="96">
                    @endif
                    <div>
                        <h1>{{ $organisation->name }}</h1>
                        <p>{{ $organisation->description }}</p>
                        <x-verification-badge :listing="$organisation" />
                    </div>
                </div>
            </div>
        </section>
        <section class="block">
            <div class="wrap">
                @if ($organisation->website_url)
                    <p><a class="label" href="{{ $organisation->website_url }}" rel="noopener noreferrer" style="border-bottom:1px solid var(--brass);text-decoration:none">{{ parse_url($organisation->website_url, PHP_URL_HOST) }} →</a></p>
                @endif
                <x-social-links :links="$organisation->socialLinks()" label="Follow on" />
                @php
                    $taggedDisciplines = $inferredDisciplines->filter(
                        fn ($discipline) => $discipline->is_published && ! $organisation->federatedDisciplines->contains($discipline),
                    );
                @endphp
                @if ($taggedDisciplines->isNotEmpty())
                    <div class="club-tags" style="margin:16px 0 28px">
                        @foreach ($taggedDisciplines as $discipline)
                            <a class="tag" href="{{ route('disciplines.show', $discipline->slug) }}">{{ $discipline->name }}</a>
                        @endforeach
                    </div>
                @endif
                @if ($organisation->federatedDisciplines->isNotEmpty())
                    <div class="sec-head">
                        <p class="label">Governs</p>
                        <h2>Disciplines</h2>
                    </div>
                    <div class="disc-grid">
                        @foreach ($organisation->federatedDisciplines as $discipline)
                            <a class="disc" href="{{ route('disciplines.show', $discipline->slug) }}">
                                <span class="fam">{{ $discipline->family->getLabel() }}</span>
                                <span class="nm">{{ $discipline->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($organisation->children->isNotEmpty())
                    <div class="sec-head" style="margin-top:40px">
                        <p class="label">Affiliated</p>
                        <h2>Member bodies</h2>
                    </div>
                    @foreach ($organisation->children as $child)
                        <a class="listing" href="{{ $child->isFederationListing() ? route('federations.show', $child->slug) : route('clubs.show', $child->slug) }}">
                            <h3>{{ $child->name }}</h3>
                            <p class="meta">{{ $child->province?->getLabel() }}</p>
                        </a>
                    @endforeach
                @endif

                @if ($events->isNotEmpty())
                    <div class="sec-head" style="margin-top:40px">
                        <p class="label">Calendar</p>
                        <h2>Hosted matches</h2>
                    </div>
                    <div class="dope-grid">
                        @foreach ($events as $event)
                            <x-event-card :event="$event" />
                        @endforeach
                    </div>
                    <x-match-disclaimer />
                @endif

                @include('public.partials.recent-results-teaser', [
                    'recentResults' => $recentResults,
                    'moreUrl' => route('federations.results', $organisation->slug),
                ])

                @if ($canAdminister)
                    <x-owner-panel title="For federation administrators">
                        <p>Manage this listing — update information, publish federation-hosted events, or embed the calendar on your site.</p>
                        <div class="owner-actions">
                            <a class="btn ghost" href="{{ $manageUrl }}">Manage this federation</a>
                        </div>
                        @if ($organisation->allowsClubFeature('embed'))
                            <div class="owner-embed">
                                <x-embed-snippet :organisation="$organisation->slug" />
                            </div>
                        @endif
                    </x-owner-panel>
                @elseif ($organisation->claimed_by === null)
                    <x-owner-panel title="For federation administrators">
                        <p>Recognise this organisation? Claim it to update the listing and publish its matches.</p>
                        <div class="owner-actions">
                            <a class="btn ghost" href="{{ route('listings.claim', ['type' => 'club', 'slug' => $organisation->slug]) }}">This is my organisation</a>
                        </div>
                    </x-owner-panel>
                @endif
            </div>
        </section>
    </main>
</x-layouts.public>
