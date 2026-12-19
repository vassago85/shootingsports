<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :robots="$seo->robots"
    :json-ld="$jsonLd"
>
    <main id="main">
        @php
            // Club's own first photo wins over the common-range fallback —
            // a club that has uploaded a clubhouse shot should beat the
            // generic range picture. Remaining photos drop into the
            // gallery section further down.
            $clubImages = $organisation->imageUrls();
            $headerImage = $clubImages[0]
                ?? $commonRanges->first(fn ($range): bool => $range->imageUrls() !== [])?->imageUrls()[0]
                ?? null;
            $galleryImages = array_slice($clubImages, 1);
        @endphp
        <section class="page-hero">
            <div @class(['wrap', 'page-hero-split' => filled($headerImage)])>
                <div>
                <p class="label">{{ collect([$organisation->type->getLabel(), $organisation->province?->getLabel()])->filter()->implode(' · ') }}</p>
                <div class="hero-row">
                    @if ($organisation->logoUrl())
                        <img class="hero-logo" src="{{ $organisation->logoUrl() }}" alt="{{ $organisation->name }} logo" width="96" height="96">
                    @endif
                    <div>
                        <h1>{{ $organisation->name }}</h1>
                        @if (filled($organisation->description))
                            @if (mb_strlen($organisation->description) > 280)
                                <div class="hero-description" x-data="{ open: false }">
                                    <p :class="{ 'is-clamped': ! open }" id="club-description">{{ $organisation->description }}</p>
                                    <button type="button" class="hero-description-toggle" x-cloak x-on:click="open = ! open" :aria-expanded="open.toString()" aria-controls="club-description" x-text="open ? 'Show less' : 'Read more'">Read more</button>
                                </div>
                            @else
                                <p>{{ $organisation->description }}</p>
                            @endif
                        @endif
                        <x-verification-badge :listing="$organisation" />
                    </div>
                </div>
                </div>
                @if (filled($headerImage))
                    <img class="page-hero-poster" src="{{ $headerImage }}" alt="{{ $organisation->name }}">
                @endif
            </div>
        </section>
        <section class="block">
            <div class="wrap">
                @php
                    $clubMeta = collect([
                        $organisation->address,
                        $organisation->town,
                        $organisation->province?->getLabel(),
                        $organisation->visitors_welcome ? 'Visitors welcome' : null,
                    ])->filter();
                @endphp
                @if ($clubMeta->isNotEmpty())
                    <p class="meta" style="font-family:var(--f-mono);font-size:13px;color:var(--slate)">{{ $clubMeta->implode(' · ') }}</p>
                @endif
                @if (filled($organisation->address))
                    <p><a class="label" href="{{ $organisation->directionsUrl() }}" rel="noopener noreferrer" target="_blank" style="border-bottom:1px solid var(--brass);text-decoration:none">Directions →</a></p>
                @endif
                @if ($organisation->website_url)
                    <p><a class="label" href="{{ $organisation->website_url }}" rel="noopener noreferrer" style="border-bottom:1px solid var(--brass);text-decoration:none">{{ parse_url($organisation->website_url, PHP_URL_HOST) }} →</a></p>
                @endif
                <x-social-links :links="$organisation->socialLinks()" label="Follow on" />
                <div style="margin:14px 0 0; display:flex; gap:10px; flex-wrap:wrap; align-items:center">
                    <a class="btn" href="{{ route('enquiries.listing', ['type' => 'organisation', 'id' => $organisation->id]) }}">Enquire via platform</a>
                    <livewire:follow-button
                        type="organisation"
                        :id="$organisation->id"
                        label="Follow this club"
                        :key="'follow-org-'.$organisation->id"
                    />
                </div>
                @if ($organisation->acceptsMembershipApplications())
                    <livewire:apply-for-membership
                        :organisation="$organisation"
                        :key="'apply-'.$organisation->id"
                    />
                @endif
                @if ($inferredDisciplines->isNotEmpty())
                    <div class="club-tags" style="margin:16px 0 28px">
                        @foreach ($inferredDisciplines as $discipline)
                            @if ($discipline->is_published)
                                @if ($organisation->province)
                                    <a class="tag" href="{{ route('disciplines.province', [$discipline->slug, $organisation->province->urlSlug()]) }}" aria-label="{{ $discipline->name }} in {{ $organisation->province->getLabel() }}">{{ $discipline->name }}</a>
                                @else
                                    <a class="tag" href="{{ route('disciplines.show', $discipline->slug) }}">{{ $discipline->name }}</a>
                                @endif
                            @endif
                        @endforeach
                    </div>
                @endif

                @if ($events->isNotEmpty())
                    <div class="sec-head">
                        <p class="label">Calendar</p>
                        <h2>Upcoming matches</h2>
                    </div>
                    <div class="dope-grid">
                        @foreach ($events as $event)
                            <x-event-card :event="$event" />
                        @endforeach
                    </div>
                    <x-match-disclaimer />
                @endif
                <p style="margin-top:18px">
                    <a class="label" href="{{ route('ical.organisation', $organisation->slug) }}" style="text-decoration:none;border-bottom:1px solid var(--brass)">Subscribe via iCal →</a>
                </p>

                @include('public.partials.recent-results-teaser', [
                    'recentResults' => $recentResults,
                    'moreUrl' => route('clubs.results', $organisation->slug),
                ])

                @if ($commonRanges->isNotEmpty())
                    <div class="sec-head" style="margin-top:36px">
                        <p class="label">Where they shoot</p>
                        <h2>Ranges commonly used</h2>
                    </div>
                    <ul class="club-ranges" style="list-style:none;padding:0;margin:0 0 28px;display:grid;gap:8px">
                        @foreach ($commonRanges as $range)
                            <li>
                                <a href="{{ route('ranges.show', $range->slug) }}">{{ $range->name }}</a>
                                @if ($range->town || $range->province)
                                    <span style="color:var(--slate);font-family:var(--f-mono);font-size:13px"> · {{ collect([$range->town, $range->province?->code()])->filter()->implode(' · ') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($galleryImages !== [])
                    <div class="sec-head" style="margin-top:36px">
                        <p class="label">Photos</p>
                        <h2>At the club</h2>
                    </div>
                    <ul class="club-gallery" style="list-style:none;padding:0;margin:0 0 28px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px">
                        @foreach ($galleryImages as $index => $url)
                            <li>
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="Open photo {{ $index + 2 }} of {{ $organisation->name }} in a new tab">
                                    <img
                                        src="{{ $url }}"
                                        alt="Photo {{ $index + 2 }} of {{ $organisation->name }}"
                                        loading="lazy"
                                        style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px;display:block"
                                    >
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Owner tools stay at the bottom. Match directors and
                     club admins only see the club they actually run.
                     Everyone else gets the claim link, and only while
                     the listing has no owner. --}}
                @if ($canAdminister)
                    <x-owner-panel title="For club administrators">
                        <p>Manage this club — update information, publish events, or embed the calendar on your site.</p>
                        <div class="owner-actions">
                            <a class="btn ghost" href="{{ $manageUrl }}">Manage this club</a>
                        </div>
                        @if ($organisation->allowsClubFeature('embed'))
                            <div class="owner-embed">
                                <x-embed-snippet :club="$organisation->slug" />
                            </div>
                        @endif
                    </x-owner-panel>
                @elseif ($organisation->claimed_by === null)
                    <x-owner-panel title="For club administrators">
                        <p>Recognise this club? Claim it to update the listing and publish its matches.</p>
                        <div class="owner-actions">
                            <a class="btn ghost" href="{{ route('listings.claim', ['type' => 'club', 'slug' => $organisation->slug]) }}">This is my club</a>
                        </div>
                    </x-owner-panel>
                @endif

                <x-report-correction type="organisation" :subject-id="$organisation->id" />
            </div>
        </section>
    </main>
</x-layouts.public>
