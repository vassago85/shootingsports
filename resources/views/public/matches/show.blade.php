<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :robots="$seo->robots"
    :json-ld="$jsonLd"
>
    @php
        $host = $event->hostOrganisation;
        $venue = $event->venue;
        $hostUrl = $host
            ? ($host->isFederationListing()
                ? route('federations.show', $host->slug)
                : route('clubs.show', $host->slug))
            : null;
        $rangeUrl = $venue ? route('ranges.show', $venue->slug) : null;
        // Multi-venue: `allVenues()` returns the pivot rows when set,
        // otherwise falls back to the single `venue_id` — same list
        // whether the match is at one range or three.
        $allVenues = $event->allVenues();
        $isMultiVenue = $allVenues->count() > 1;
    @endphp
    @php $headerImage = $event->bannerUrl(); @endphp
    <main id="main" class="match-page">
        <section class="page-hero">
            <div @class(['wrap', 'page-hero-split' => filled($headerImage)])>
                <div>
                <p class="label">{{ \App\Support\EventDate::headline($event->starts_at, $event->ends_at) }}</p>
                <h1>{{ $event->title }}</h1>
                @php
                    $hostName = $event->listedHost();
                    $place = $event->listedLocation();
                @endphp
                @if ($hostName || $place)
                    <p>
                        @if ($hostName)
                            @if ($hostUrl)
                                <a href="{{ $hostUrl }}">{{ $hostName }}</a>
                            @else
                                {{ $hostName }}
                            @endif
                        @endif
                        @if ($place)
                            @if ($hostName) · @endif
                            @if ($rangeUrl)
                                <a href="{{ $rangeUrl }}">{{ $place }}</a>
                            @else
                                {{ $place }}
                            @endif
                        @endif
                    </p>
                @endif
                @php
                    $eventProvince = $event->venue?->province ?? ($event->venue_id === null ? $event->hostOrganisation?->province : null);
                    $hubs = $event->disciplines
                        ->map(fn ($discipline) => $discipline->is_published ? $discipline : $discipline->parent)
                        ->filter(fn ($discipline) => $discipline?->is_published)
                        ->unique('id');
                @endphp
                @if ($hubs->isNotEmpty())
                    <p>
                        @foreach ($hubs as $hub)
                            @if (! $loop->first) · @endif
                            @if ($eventProvince)
                                <a href="{{ route('disciplines.province', [$hub->slug, $eventProvince->urlSlug()]) }}">{{ $hub->name }} in {{ $eventProvince->getLabel() }}</a>
                            @else
                                <a href="{{ route('disciplines.show', $hub->slug) }}">{{ $hub->name }}</a>
                            @endif
                        @endforeach
                    </p>
                @endif
                <div class="pill-row" style="position:static;margin-top:8px">
                    <x-event-status-pill :event="$event" />
                </div>
                </div>
                @if (filled($headerImage))
                    <img class="page-hero-poster" src="{{ $headerImage }}" alt="{{ $event->title }} poster">
                @endif
            </div>
        </section>
        <section class="block">
            <div class="wrap">
                {{-- Bundle A #6: facts-first two-column layout.
                     Poster capped left; sticky fact card right with
                     the primary Enter here CTA. --}}
                @php
                    $bannerUrl = $event->bannerUrl();
                    $plainDescription = trim((string) preg_replace('/\s+/', ' ', (string) $event->description));
                    $descriptionIsShort = $plainDescription === '' || mb_strlen($plainDescription) <= 160;
                    $hasCoordinates = $venue !== null && $venue->lat !== null && $venue->lng !== null;
                    $hasAddress = $venue !== null && filled($venue->address);
                    // Short copy with nowhere to put a map stacks into one column.
                    // A venue address or coordinates keeps the two-column layout.
                    $stackLayout = $descriptionIsShort && ! $hasCoordinates && ! $hasAddress;
                    $relatedDiscipline = $event->primaryDiscipline() ?? $event->disciplines->first();
                    $distance = \App\Support\EventSpecRows::distance($event);
                    $showMatchInfo = ! $stackLayout && (
                        $allVenues->isNotEmpty()
                        || filled($relatedDiscipline?->name)
                        || filled($distance)
                        || $event->level !== null
                        || filled($event->listedHost())
                    );
                    $showMedia = $showMatchInfo
                        || filled($bannerUrl)
                        || filled($event->description)
                        || $event->openForTeamEntries();
                    $mapSrc = null;

                    if ($hasCoordinates) {
                        $lat = (float) $venue->lat;
                        $lng = (float) $venue->lng;
                        $mapSrc = 'https://maps.google.com/maps?q='.rawurlencode($lat.','.$lng).'&z=14&output=embed';
                    }
                @endphp
                <div @class([
                    'match-layout',
                    'is-stacked' => $stackLayout,
                    'is-facts-only' => $stackLayout && ! $showMedia,
                ])>
                    @if ($showMedia)
                        <div class="match-layout-media">
                            @if (filled($bannerUrl))
                                <figure class="match-poster">
                                    <img src="{{ $bannerUrl }}" alt="{{ $event->title }} match poster">
                                </figure>
                            @endif
                            @if ($event->description)
                                <div class="prose">{!! nl2br(e($event->description)) !!}</div>
                            @endif
                            @if ($showMatchInfo)
                                <section class="match-info">
                                    <h2>Match info</h2>
                                    @if ($mapSrc)
                                        <div class="match-map">
                                            <iframe
                                                title="Map of {{ $venue->name }}"
                                                src="{{ $mapSrc }}"
                                                loading="lazy"
                                                referrerpolicy="no-referrer-when-downgrade"
                                            ></iframe>
                                        </div>
                                    @endif
                                    <dl>
                                        @if ($allVenues->isNotEmpty())
                                            <div>
                                                <dt>{{ $isMultiVenue ? 'Venues' : 'Venue' }}</dt>
                                                <dd>
                                                    @foreach ($allVenues as $listedVenue)
                                                        <span class="match-info-place">
                                                            <a href="{{ route('ranges.show', $listedVenue->slug) }}">{{ $listedVenue->name }}</a>
                                                            @if (filled($listedVenue->address))
                                                                <span>{{ $listedVenue->address }}</span>
                                                            @endif
                                                            @php
                                                                $where = collect([$listedVenue->town, $listedVenue->province?->getLabel()])->filter()->implode(' · ');
                                                            @endphp
                                                            @if ($where !== '')
                                                                <span>{{ $where }}</span>
                                                            @endif
                                                            <a href="{{ $listedVenue->directionsUrl() }}" rel="noopener noreferrer" target="_blank">Directions</a>
                                                        </span>
                                                    @endforeach
                                                </dd>
                                            </div>
                                        @endif
                                        @if (filled($relatedDiscipline?->name))
                                            <div>
                                                <dt>Discipline</dt>
                                                <dd>{{ $relatedDiscipline->name }}</dd>
                                            </div>
                                        @endif
                                        @if (filled($distance))
                                            <div>
                                                <dt>Distance</dt>
                                                <dd>{{ $distance }}</dd>
                                            </div>
                                        @endif
                                        @if ($event->level)
                                            <div>
                                                <dt>Level</dt>
                                                <dd>{{ $event->level->getLabel() }}</dd>
                                            </div>
                                        @endif
                                        @if ($organiser = $event->listedHost())
                                            <div>
                                                <dt>Organiser</dt>
                                                <dd>
                                                    @if ($hostUrl)
                                                        <a href="{{ $hostUrl }}">{{ $organiser }}</a>
                                                    @else
                                                        {{ $organiser }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endif
                                    </dl>
                                </section>
                            @endif
                            @if ($event->openForTeamEntries())
                                <livewire:submit-team-entry :event="$event" :key="'team-entry-'.$event->id" />
                            @endif
                        </div>
                    @endif

                    <aside class="match-facts">
                        <dl class="dope-rows">
                            <div class="r">
                                <dt>Date</dt>
                                <dd>{{ \App\Support\EventDate::fact($event->starts_at, $event->ends_at) }}</dd>
                            </div>
                            @foreach ($specs as [$label, $value])
                                @if ($label === 'Venue' && $isMultiVenue)
                                    {{-- Multi-venue matches list every range on its own row,
                                         each with a day label and directions link. --}}
                                    <div class="r">
                                        <dt>{{ $allVenues->count() }} venues</dt>
                                        <dd>
                                            <ul style="list-style:none;margin:0;padding:0;display:grid;gap:6px">
                                                @foreach ($allVenues as $ev)
                                                    <li>
                                                        @if ($ev->pivot?->day_label)
                                                            <b>{{ $ev->pivot->day_label }}:</b>
                                                        @endif
                                                        <a href="{{ route('ranges.show', $ev->slug) }}">{{ $ev->name }}</a>
                                                        · <a href="{{ $ev->directionsUrl() }}" rel="noopener noreferrer" target="_blank">Directions</a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </dd>
                                    </div>
                                @elseif ($label === 'Venue' && $rangeUrl)
                                    <div class="r">
                                        <dt>Venue</dt>
                                        <dd>
                                            <a href="{{ $rangeUrl }}">{{ $value }}</a>
                                            @if ($venue)
                                                · <a href="{{ $venue->directionsUrl() }}" rel="noopener noreferrer" target="_blank">Directions</a>
                                            @endif
                                        </dd>
                                    </div>
                                @else
                                    <div class="r"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                                @endif
                            @endforeach
                            @if ($event->level)
                                <div class="r"><dt>Level</dt><dd>{{ $event->level->getLabel() }}</dd></div>
                            @endif
                        </dl>

                        @if ($event->partners->isNotEmpty())
                            <div class="match-partners">
                                <h2>Partners</h2>
                                <ul>
                                    @foreach ($event->partners as $partner)
                                        <li>
                                            <a href="{{ route('suppliers.show', $partner) }}">
                                                @if ($partner->logoUrl())
                                                    <img src="{{ $partner->logoUrl() }}" alt="">
                                                @else
                                                    <span class="match-partner-mark">{{ $partner->initials() }}</span>
                                                @endif
                                                <span>{{ $partner->name }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @php
                            $isPast = $event->hasPassed();
                            $isFull = $event->status === \App\Enums\EventStatus::Full;
                            $hasExternalEntry = filled($event->entry_url);
                            $hasPlatformEntry = $event->openForPlatformEntries();
                            $hasTeamEntry = $event->openForTeamEntries();
                        @endphp

                        @if ($hasTeamEntry)
                            <div class="match-entry-cta">
                                <a class="btn" href="#team-entry">Enter your team →</a>
                                <p class="match-entry-note">
                                    Teams of {{ $event->team_size }}. Your entry goes straight to the organiser.
                                    @if ($hasExternalEntry)
                                        Prefer paper? <a href="{{ $event->entry_url }}" rel="noopener noreferrer" target="_blank">Open the entry form</a>.
                                    @endif
                                </p>
                            </div>
                        @endif

                        {{-- Before the match, Enter is the primary action.
                             After the date, we stop shouting "Enter here"
                             so the personal log takes the lead below. A
                             Full status also suppresses the CTA so a
                             live entry form does not contradict the pill
                             at the top of the page. --}}
                        @if (! $isPast && ! $isFull && $hasExternalEntry && ! $hasTeamEntry)
                            <div class="match-entry-cta">
                                <a
                                    class="btn"
                                    href="{{ $event->entry_url }}"
                                    rel="noopener noreferrer"
                                    target="_blank"
                                >Enter here →</a>
                                <p class="match-entry-note">
                                    Opens {{ parse_url($event->entry_url, PHP_URL_HOST) ?: 'the host\'s entry page' }} in a new tab.
                                    We list third-party events. We are not the organiser.
                                    See <a href="{{ route('terms') }}">Terms of Use</a>.
                                </p>
                            </div>
                        @endif

                        @if (! $isPast && $isFull)
                            <p class="match-entry-note" style="margin-top:12px">
                                Entries are closed — this match is full. Ask the organiser about a waiting list.
                            </p>
                        @endif

                        @if (! $isPast && $hasPlatformEntry)
                            <livewire:enter-event :event="$event" :key="'enter-'.$event->id" />
                        @endif

                        {{-- Secondary actions. Save + I shot this + Share.
                             After the match, the personal log promotes. --}}
                        <div class="match-secondary">
                            <a class="btn ghost" href="{{ route('ical.event', $event) }}">Add to calendar</a>
                            @auth
                                <livewire:save-to-calendar :event="$event" variant="button" :key="'save-match-'.$event->id" />
                                <livewire:log-attendance :event="$event" :key="'log-match-'.$event->id" />
                            @else
                                <x-auth-gate action="save" label="Save to my Shooting Sports account" />
                                <x-auth-gate action="log" label="I shot this" />
                            @endauth
                            <button
                                type="button"
                                class="btn ghost"
                                data-share
                                data-share-title="{{ $event->title }}"
                                data-share-url="{{ route('events.show', $event->slug) }}"
                            >Share</button>
                        </div>

                        @if ($isPast && $hasExternalEntry)
                            <p class="match-entry-note" style="margin-top:12px">
                                Entries closed. External entry page was
                                <a href="{{ $event->entry_url }}" rel="noopener noreferrer" target="_blank">{{ parse_url($event->entry_url, PHP_URL_HOST) ?: 'the host page' }}</a>.
                            </p>
                        @endif

                        <p class="match-entry-note" style="margin-top:14px">
                            <a href="{{ route('enquiries.listing', ['type' => 'event', 'id' => $event->id]) }}">Ask the organiser</a>
                            @if ($event->source)
                                · Source: {{ $event->source->getLabel() }}
                            @endif
                            @if ($event->last_verified_at)
                                · Checked {{ $event->last_verified_at->timezone(config('app.timezone'))->format('j M Y') }}
                            @endif
                        </p>

                        <x-social-links :links="$event->socialLinks()" label="Follow this match" style="margin-top:14px" />

                        @if ($articles->isNotEmpty())
                            <div class="match-partners">
                                <h2>Activity</h2>
                                <ul>
                                    @foreach ($articles as $article)
                                        <li><a href="{{ route('feed', ['discipline' => $article->disciplines->first()?->slug]) }}">{{ $article->title }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($hostUrl || $rangeUrl)
                            <p class="match-named-links">
                                @if ($hostUrl)
                                    <a href="{{ $hostUrl }}">{{ $host->name }}</a>
                                @endif
                                @if ($rangeUrl)
                                    @if ($hostUrl) · @endif
                                    <a href="{{ $rangeUrl }}">{{ $venue->name }}</a>
                                @endif
                            </p>
                        @endif
                    </aside>
                </div>

                <div class="match-sponsor">
                    @foreach ($event->disciplines->flatMap(fn ($sport) => $sport->divisions())->unique(fn ($division) => $division->value)->take(3) as $sponsorDivision)
                        <x-ad-slot page="disciplines" placement-slot="category_sponsor" :division="$sponsorDivision" :limit="1" hide-when-vacant />
                    @endforeach
                    <x-ad-slot page="disciplines" placement-slot="category_sponsor" :disciplines="$event->disciplines" :limit="1" hide-when-vacant />
                </div>

                @php $relatedCount = ($relatedEvents ?? collect())->count(); @endphp
                @if ($relatedCount > 0)
                    <section class="match-related">
                        <div class="sec-head">
                            <p class="label">Also on the calendar</p>
                            <h2>Other {{ $relatedDiscipline?->name ?? 'matches' }} coming up</h2>
                        </div>
                        @if ($relatedCount < 3)
                            <div class="match-minis">
                                @foreach ($relatedEvents as $related)
                                    <x-event-compact-row :event="$related" />
                                @endforeach
                            </div>
                        @else
                            <div class="dope-grid">
                                @foreach ($relatedEvents as $related)
                                    <x-event-card :event="$related" :show-save="false" />
                                @endforeach
                            </div>
                        @endif
                        @if ($relatedDiscipline)
                            <p class="match-related-all">
                                <a href="{{ route('calendar', ['discipline' => $relatedDiscipline->slug]) }}">View all {{ $relatedDiscipline->name }} events →</a>
                            </p>
                        @endif
                    </section>
                @endif

                @if (($upcomingByHost ?? collect())->isNotEmpty())
                    {{-- Past-match surfacing: a shooter landing on an
                         old match shouldn't hit a dead end. Show the
                         same host club's next few matches so the
                         page has a clear next step. --}}
                    <section class="match-related">
                        <div class="sec-head">
                            <p class="label">Next from this club</p>
                            <h2>Upcoming at {{ $host?->name ?? 'this club' }}</h2>
                        </div>
                        @if ($upcomingByHost->count() < 3)
                            <div class="match-minis">
                                @foreach ($upcomingByHost as $next)
                                    <x-event-compact-row :event="$next" />
                                @endforeach
                            </div>
                        @else
                            <div class="dope-grid">
                                @foreach ($upcomingByHost as $next)
                                    <x-event-card :event="$next" :show-save="false" />
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Owner / admin panel — sits at the bottom so shooter
                     actions above stay uncluttered. Only rendered when
                     something is genuinely unclaimed. --}}
                @if (($host && $host->claimed_by === null) || ($venue && $venue->claimed_by === null))
                    <x-owner-panel title="For match directors & range operators">
                        <p>Recognise this match or venue? Claim it and unlock director tools.</p>
                        <div class="owner-actions">
                            @if ($host && $host->claimed_by === null)
                                <a class="btn ghost" href="{{ route('listings.claim', ['type' => 'match', 'slug' => $event->slug]) }}">This is my match</a>
                            @endif
                            @if ($venue && $venue->claimed_by === null)
                                <a class="btn ghost" href="{{ route('listings.claim', ['type' => 'range', 'slug' => $venue->slug]) }}">This is my range</a>
                            @endif
                        </div>
                    </x-owner-panel>
                @endif

                <x-report-correction type="event" :subject-id="$event->id" />
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-share]');
            if (! button) { return; }
            const url = button.getAttribute('data-share-url') || window.location.href;
            const title = button.getAttribute('data-share-title') || document.title;
            if (navigator.share) {
                navigator.share({ title, url }).catch(() => {});
                return;
            }
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    const original = button.textContent;
                    button.textContent = 'Link copied';
                    setTimeout(() => { button.textContent = original; }, 2000);
                }).catch(() => window.prompt('Copy link', url));
                return;
            }
            window.prompt('Copy link', url);
        });
    </script>
</x-layouts.public>
