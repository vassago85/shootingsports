@props(['current' => null])

@php
    $user = auth()->user();
    $items = [
        ['key' => 'home', 'label' => 'My home', 'url' => route('me')],
        ['key' => 'calendar', 'label' => 'Calendar', 'url' => route('my-calendar')],
        ['key' => 'log', 'label' => 'Log', 'url' => route('my-log')],
        ['key' => 'settings', 'label' => 'Settings', 'url' => route('me.settings')],
    ];

    if ($user?->hasDeskAccess()) {
        $items[] = ['key' => 'manage', 'label' => 'Manage', 'url' => url('/desk')];
    }
@endphp

<nav class="me-subnav" aria-label="My account">
    <div class="wrap">
        <ul>
            @foreach ($items as $item)
                <li>
                    <a href="{{ $item['url'] }}" @if ($current === $item['key']) aria-current="page" class="on" @endif>{{ $item['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</nav>
