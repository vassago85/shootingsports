@props(['current' => null])

@php
    /*
     * Tab strip across the top of every /me page. Items come from
     * App\Support\AccountNav::items() so this strip, the avatar
     * dropdown, the mobile drawer, and the /more page stay in step.
     * `current` is the item key ('home', 'saved', 'log', 'settings')
     * and still wins over the route-pattern match so a child page
     * can force its own active tab without touching the support class.
     */
    $items = \App\Support\AccountNav::items();
    $extras = \App\Support\AccountNav::extrasFor(auth()->user());
@endphp

<nav class="me-subnav" aria-label="My account">
    <div class="wrap">
        <ul>
            @foreach ($items as $item)
                @php
                    $active = $current === null
                        ? \App\Support\AccountNav::isActive($item)
                        : $current === $item['key'];
                @endphp
                <li>
                    <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" class="on" @endif>{{ $item['label'] }}</a>
                </li>
            @endforeach
            @foreach ($extras as $extra)
                <li>
                    <a href="{{ $extra['url'] }}">{{ $extra['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</nav>
