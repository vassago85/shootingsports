@php
    use Illuminate\Support\Facades\Route as RouteFacade;

    /*
     * Four-tab bottom bar that matches the mobile app layout
     * (Matches, Find, Saved, Me). This Weekend moved to a chip on
     * Matches; the More page is reachable from the footer and the
     * hamburger, so it's not a tab anymore. Hidden above the mobile
     * breakpoint in CSS; adds bottom padding to the body on narrow
     * screens so content clears the fixed bar.
     */

    $meHref = auth()->check()
        ? route('me')
        : route('login', ['redirect' => route('me')]);

    $savedHref = auth()->check()
        ? route('my-calendar')
        : route('login', ['redirect' => route('saved')]);

    $items = [
        [
            'label' => 'Matches',
            'href' => route('calendar'),
            'active' => request()->routeIs('calendar', 'calendar.month', 'events.show', 'weekend', 'answers.*'),
            'icon' => 'calendar',
        ],
        [
            'label' => 'Find',
            'href' => route('map'),
            'active' => request()->routeIs('map', 'find'),
            'icon' => 'find',
        ],
        [
            'label' => 'Saved',
            'href' => $savedHref,
            'active' => request()->routeIs('saved', 'my-calendar', 'my-calendar.*'),
            'icon' => 'bookmark',
        ],
        [
            'label' => 'Me',
            'href' => $meHref,
            'active' => request()->routeIs('me', 'me.*', 'settings.*', 'my-log', 'my-log.*', 'my-library', 'my-memberships', 'my-memberships.*'),
            'icon' => 'person',
        ],
    ];
@endphp

<nav class="mobile-bottom-nav" aria-label="Main">
    @foreach ($items as $item)
        <a
            href="{{ $item['href'] }}"
            class="mobile-bottom-nav-item {{ $item['active'] ? 'is-active' : '' }}"
            @if ($item['active']) aria-current="page" @endif
        >
            <span class="mobile-bottom-nav-icon" aria-hidden="true">
                @switch($item['icon'])
                    @case('calendar')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        @break
                    @case('find')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        @break
                    @case('bookmark')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                        @break
                    @case('person')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        @break
                @endswitch
            </span>
            <span class="mobile-bottom-nav-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
