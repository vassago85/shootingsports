@php
    /*
     * Mobile drawer nav. Browse items share one source (PublicNav)
     * with the desktop bar, and the signed-in account block shares
     * one source (AccountNav) with the avatar dropdown, the /more
     * page, and the x-me-subnav tab strip.
     */
    $items = \App\Support\PublicNav::items();
    $listEventUrl = \App\Support\ListEventDestination::url(auth()->user());
    $listBusinessUrl = \App\Support\ListBusinessDestination::url(auth()->user());
    $accountItems = \App\Support\AccountNav::items();
    $accountExtras = \App\Support\AccountNav::extrasFor(auth()->user());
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
        @foreach ($accountItems as $item)
            <a href="{{ route($item['route']) }}" @if (\App\Support\AccountNav::isActive($item)) aria-current="page" class="on" @endif>{{ $item['label'] }}</a>
        @endforeach
        @foreach ($accountExtras as $extra)
            <a href="{{ $extra['url'] }}">{{ $extra['label'] }}</a>
        @endforeach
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
