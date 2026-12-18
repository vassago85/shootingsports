@php
    /*
     * Desktop avatar dropdown. Renders the signed-in menu from
     * App\Support\AccountNav so this control, the mobile drawer, the
     * /more page, and the x-me-subnav tab strip share one list.
     */
    $user = auth()->user();
    $items = \App\Support\AccountNav::items();
    $extras = \App\Support\AccountNav::extrasFor($user);
    $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if ($initials === '') {
        $initials = '?';
    }
@endphp
<div
    class="account-menu"
    x-data="{ open: false }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
>
    <button
        type="button"
        class="account-toggle"
        :aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="menu"
        aria-controls="account-menu-panel"
        aria-label="Account menu for {{ $user->name }}"
        @click="open = ! open"
    >{{ $initials }}</button>
    <div
        id="account-menu-panel"
        class="account-panel"
        x-show="open"
        x-cloak
        x-transition.opacity.duration.150ms
        role="menu"
        @focusout="if (! $event.currentTarget.contains($event.relatedTarget)) { open = false }"
    >
        @foreach ($items as $item)
            <a role="menuitem" href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
        @endforeach
        @foreach ($extras as $extra)
            <a role="menuitem" href="{{ $extra['url'] }}">{{ $extra['label'] }}</a>
        @endforeach
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem">Log out</button>
        </form>
    </div>
</div>
