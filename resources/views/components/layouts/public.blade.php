@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => null,
    'image' => null,
    'jsonLd' => null,
    'branded' => true,
])
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-seo-meta
        :title="$title"
        :description="$description"
        :canonical="$canonical"
        :robots="$robots"
        :image="$image"
        :json-ld="$jsonLd"
        :branded="$branded"
    />
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0e3328">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Inter:wght@400;500;600&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="ss-public">
    <x-google-tag-manager part="body" />
    <a class="skip" href="#main">Skip to content</a>
    <header class="nav">
        <div class="nav-in">
            <a class="brand" href="{{ route('home') }}">
                <x-brand-logo />
                <span class="brand-kicker">SA register</span>
            </a>
            <x-public-nav />
            <div class="nav-cta">
                <a class="nav-search" href="{{ route('search') }}" aria-label="Search the site">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20l-3.5-3.5"/>
                    </svg>
                </a>
                @php $listBusinessUrl = \App\Support\ListBusinessDestination::url(auth()->user()); @endphp
                @if ($listBusinessUrl)
                    <a class="btn ghost on-dark" href="{{ $listBusinessUrl }}">List your business</a>
                @endif
                <a class="btn lime" href="{{ \App\Support\ListEventDestination::url(auth()->user()) }}">List an event</a>
                @auth
                    <x-account-menu />
                @else
                    <a class="nav-signin" href="{{ route('login') }}">Sign in</a>
                @endauth
            </div>
            <button class="hamburger" id="burger" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu">Menu</button>
        </div>
        <x-public-nav-mobile />
    </header>

    {{ $slot }}

    {{-- Freemium demand-capture modal. Never opens on load; only listens
         for the open-upgrade-prompt event dispatched by FollowButton,
         CalendarFilter, the /my-calendar cut-off and future triggers. --}}
    <livewire:upgrade-prompt />

    {{-- Umami event helper. Bridges Livewire dispatches to the tracker
         when both env vars are set — a no-op otherwise (silent for
         local dev / preview). --}}
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('umami-track', (payload) => {
                if (typeof window.umami === 'undefined' || typeof window.umami.track !== 'function') {
                    return;
                }
                const event = payload && payload.name ? payload.name : 'event';
                const data = payload && payload.trigger ? { trigger: payload.trigger } : {};
                try {
                    window.umami.track(event, data);
                } catch (e) {
                    // Do not crash the page on tracker errors.
                }
            });
        });
    </script>

    <footer class="site">
        <div class="wrap">
            <div class="foot-grid">
                <div class="foot-about">
                    <a class="brand" href="{{ route('home') }}" style="margin-right:0">
                        <x-brand-logo />
                        <span class="brand-kicker">SA register</span>
                    </a>
                    <p>Free for clubs and federations. We don't take sides.</p>
                    <p class="foot-quiet">Not a firearms dealer. We don't handle sales or transfers.</p>
                    <livewire:newsletter-signup />
                    <p class="foot-contact"><a href="{{ route('contact') }}">Contact us</a></p>
                </div>
                <div>
                    <h4>Browse</h4>
                    <ul>
                        <li><a href="{{ route('calendar') }}">Events</a></li>
                        <li><a href="{{ route('disciplines.index') }}">Sports</a></li>
                        <li><a href="{{ route('clubs.index') }}">Clubs</a></li>
                        <li><a href="{{ route('ranges.index') }}">Ranges</a></li>
                        <li><a href="{{ route('suppliers.index') }}">Suppliers</a></li>
                        <li><a href="{{ route('glossary') }}">Glossary</a></li>
                    </ul>
                </div>
                <div>
                    <h4>For organisers</h4>
                    <ul>
                        <li><a href="{{ route('claim') }}">For clubs</a></li>
                        <li><a href="{{ \App\Support\ListEventDestination::url(auth()->user()) }}">List an event</a></li>
                        @if ($listBusiness = \App\Support\ListBusinessDestination::url(auth()->user()))
                            <li><a href="{{ $listBusiness }}">List your business</a></li>
                        @else
                            <li><a href="{{ route('suppliers.onboard') }}">My business</a></li>
                        @endif
                        <li><a href="{{ route('embed.docs') }}">Embed the calendar</a></li>
                    </ul>
                </div>
                <div>
                    <h4>About</h4>
                    <ul>
                        <li><a href="{{ route('advertise') }}">Advertise</a></li>
                        <li><a href="{{ route('safe-citizen') }}">Safe Citizen</a></li>
                        <li><a href="{{ route('contact') }}">Contact</a></li>
                        <li><a href="{{ route('terms') }}">Terms of Use</a></li>
                        <li><a href="{{ route('privacy') }}">Privacy &amp; POPIA</a></li>
                    </ul>
                </div>
            </div>
            <div class="foot-bottom">
                <x-media-partner />
                @if (filled(config('seo.facebook_url')))
                    <a href="{{ config('seo.facebook_url') }}" rel="noopener noreferrer" target="_blank">Facebook<span class="sr-only"> (opens in a new tab)</span></a>
                @endif
                <span>Not a firearms dealer. We don't handle sales or transfers.</span>
                <span>&copy; {{ date('Y') }} Shooting Sports. All rights reserved.</span>
            </div>
        </div>
    </footer>
    @livewireScripts

    {{-- Mobile-first bottom nav. Hidden above the mobile breakpoint
         in CSS; adds bottom padding to the body so content and the
         footer clear the fixed bar on narrow screens. --}}
    <x-mobile-bottom-nav />
</body>
</html>
