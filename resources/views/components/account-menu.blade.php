@php
    $user = auth()->user();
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
        <a role="menuitem" href="{{ route('me') }}">My home</a>
        <a role="menuitem" href="{{ route('my-calendar') }}">My calendar</a>
        <a role="menuitem" href="{{ route('my-library') }}">My library</a>
        <a role="menuitem" href="{{ route('my-log') }}">My log</a>
        <a role="menuitem" href="{{ route('settings.notifications') }}">Email preferences</a>
        @if ($user->isSupplier())
            <a role="menuitem" href="{{ route('suppliers.onboard') }}">My business</a>
        @endif
        @if ($user->is_staff || $user->hasDeskAccess())
            <a role="menuitem" href="{{ url('/desk') }}">Desk</a>
        @endif
        @if ($user->is_staff)
            <a role="menuitem" href="{{ url('/admin') }}">Admin</a>
        @endif
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem">Log out</button>
        </form>
    </div>
</div>
