@php
    /*
     * Mobile drawer nav. Same items as x-public-nav (desktop) via
     * App\Support\PublicNav — hubs expand flat here (no popover)
     * with a small header row so the grouping stays obvious.
     */
    $items = \App\Support\PublicNav::items();
@endphp
<nav class="mobile-menu" id="mobile-menu" aria-label="Mobile">
    <a href="{{ route('search') }}" class="{{ request()->routeIs('search') ? 'on' : '' }}">Search</a>
    @foreach ($items as $item)
        @php $active = \App\Support\PublicNav::isActive($item); @endphp
        @if (($item['label'] ?? '') === 'Events')
            <div class="mobile-hub">
                <span class="mobile-hub-label">Events</span>
                <a href="{{ route('calendar') }}" class="mobile-hub-item {{ request()->routeIs('calendar') ? 'on' : '' }}">List</a>
                <a href="{{ route('calendar.month') }}" class="mobile-hub-item {{ request()->routeIs('calendar.month') ? 'on' : '' }}">Month</a>
                <a href="{{ route('map') }}" class="mobile-hub-item {{ request()->routeIs('map') ? 'on' : '' }}">Match map</a>
            </div>
            @php
                $listEventUrl = \App\Support\ListEventDestination::url(auth()->user());
                $listEventActive = request()->routeIs('events.list', 'events.submit');
            @endphp
            <a href="{{ $listEventUrl }}" class="{{ $listEventActive ? 'on' : '' }}">List an event</a>
        @elseif (empty($item['children']))
            <a
                href="{{ route($item['route']) }}"
                class="{{ $active ? 'on' : '' }}"
                @if ($active) aria-current="page" @endif
            >{{ $item['label'] }}</a>
        @else
            <div class="mobile-hub">
                <span class="mobile-hub-label">{{ $item['label'] }}</span>
                @foreach ($item['children'] as $child)
                    @continue(($child['route'] ?? '') === 'map')
                    @php $childActive = \App\Support\PublicNav::isActive($child); @endphp
                    <a
                        href="{{ route($child['route']) }}"
                        class="mobile-hub-item {{ $childActive ? 'on' : '' }}"
                        @if ($childActive) aria-current="page" @endif
                    >{{ $child['label'] }}</a>
                @endforeach
            </div>
        @endif
    @endforeach

    <a href="{{ route('feed') }}" class="{{ request()->routeIs('feed') ? 'on' : '' }}">Activity</a>
    {{-- Entry point into the mobile-first web app. Mirrors the
         "Open the app" link in the footer so the hamburger menu can
         launch it directly on phones, without scrolling to the bottom
         of the page first. --}}
    <a href="{{ url('/app/') }}">Open the app</a>
    <a href="{{ route('claim') }}">For clubs</a>

    @auth
        <a href="{{ route('me') }}">My home</a>
        <a href="{{ route('my-calendar') }}">My calendar</a>
        <a href="{{ route('my-library') }}">My library</a>
        <a href="{{ route('my-log') }}">My log</a>
        <a href="{{ route('settings.notifications') }}">Notifications</a>
        @if (auth()->user()?->is_staff || auth()->user()?->hasDeskAccess())
            <a href="{{ url('/desk') }}">Desk</a>
        @endif
        @if (auth()->user()?->is_staff)
            <a href="{{ url('/admin') }}">Admin</a>
        @endif
        @if (auth()->user()?->isSupplier())
            <a href="{{ route('suppliers.onboard') }}">My business</a>
        @else
            <a href="{{ route('suppliers.start') }}">List your business</a>
        @endif
    @else
        <a href="{{ route('login') }}">Sign in</a>
        <a href="{{ route('register') }}">Create an account</a>
    @endauth
    <a href="{{ route('advertise') }}">Advertise</a>
</nav>
