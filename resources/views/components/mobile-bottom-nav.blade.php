@php
    use Illuminate\Support\Facades\Route as RouteFacade;

    $items = [
        [
            'label' => 'This Weekend',
            'href' => route('weekend'),
            'active' => request()->routeIs('weekend'),
            'icon' => 'calendar-day',
        ],
        [
            'label' => 'Calendar',
            'href' => route('calendar'),
            'active' => request()->routeIs('calendar', 'calendar.month', 'map', 'events.show'),
            'icon' => 'calendar',
        ],
        [
            'label' => 'Saved',
            'href' => auth()->check() && RouteFacade::has('saved')
                ? route('saved')
                : route('login', ['redirect' => RouteFacade::has('saved') ? route('saved') : null]),
            'active' => request()->routeIs('saved'),
            'icon' => 'bookmark',
        ],
        [
            'label' => 'More',
            'href' => route('more'),
            'active' => request()->routeIs('more'),
            'icon' => 'menu',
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
                    @case('calendar-day')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><circle cx="12" cy="16" r="2.5" fill="currentColor"/></svg>
                        @break
                    @case('calendar')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        @break
                    @case('bookmark')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                        @break
                    @case('menu')
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                        @break
                @endswitch
            </span>
            <span class="mobile-bottom-nav-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
