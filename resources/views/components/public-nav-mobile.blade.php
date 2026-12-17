@php
    /*
     * Mobile drawer nav. Same items as x-public-nav (desktop) via
     * App\Support\PublicNav — hubs expand flat here (no popover)
     * with a small header row so the grouping stays obvious.
     */
    $items = \App\Support\PublicNav::items();
    $listEventUrl = \App\Support\ListEventDestination::url(auth()->user());
    $listBusinessUrl = \App\Support\ListBusinessDestination::url(auth()->user());
@endphp
<nav class="mobile-menu" id="mobile-menu" aria-label="Mobile">
    <a href="{{ route('search') }}" class="{{ request()->routeIs('search') ? 'on' : '' }}">Search</a>
    @foreach ($items as $item)
        @php $active = \App\Support\PublicNav::isActive($item); @endphp
        @if (empty($item['children']))
            <a
                href="{{ route($item['route']) }}"
                class="{{ $active ? 'on' : '' }}"
                @if ($active) aria-current="page" @endif
            >{{ $item['label'] }}</a>
        @else
            <div class="mobile-hub">
                <span class="mobile-hub-label">{{ $item['label'] }}</span>
                @foreach ($item['children'] as $child)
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

    <a href="{{ $listEventUrl }}" class="{{ request()->routeIs('events.list', 'events.submit') ? 'on' : '' }}">List an event</a>
    @if ($listBusinessUrl)
        <a href="{{ $listBusinessUrl }}">List your business</a>
    @endif
    <a href="{{ route('claim') }}">For clubs</a>

    @auth
        <a href="{{ route('me') }}">My home</a>
        <a href="{{ route('my-calendar') }}">My calendar</a>
        <a href="{{ route('my-library') }}">My library</a>
        <a href="{{ route('my-log') }}">My log</a>
        <a href="{{ route('settings.notifications') }}">Email preferences</a>
        <a href="{{ route('me.settings') }}">Settings</a>
        @if (auth()->user()?->is_staff || auth()->user()?->hasDeskAccess())
            <a href="{{ url('/desk') }}">Desk</a>
        @endif
        @if (auth()->user()?->is_staff)
            <a href="{{ url('/admin') }}">Admin</a>
        @endif
        @if (auth()->user()?->isSupplier())
            <a href="{{ route('suppliers.onboard') }}">My business</a>
        @endif
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    @else
        <a href="{{ route('login') }}">Sign in</a>
        <a href="{{ route('register') }}">Create an account</a>
    @endauth
    <a href="{{ route('advertise') }}">Advertise</a>
</nav>
