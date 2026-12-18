<x-layouts.public
    title="More"
    description="Everything else on Shooting Sports: clubs, ranges, magazine, contact and more."
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap" style="max-width:820px">
                <p class="label">Shooting Sports</p>
                <h1>More</h1>
                <p class="lede">
                    The rest of the site: clubs, ranges, magazine, contact,
                    and the list-your-business flow.
                </p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:820px">
                <ul class="more-links">
                    <li><a href="{{ route('clubs.index') }}">Clubs and associations</a></li>
                    <li><a href="{{ route('ranges.index') }}">Ranges</a></li>
                    <li><a href="{{ route('disciplines.index') }}">Sports</a></li>
                    @if (\App\Models\MagazineIssue::query()->published()->exists())
                        <li><a href="{{ route('magazines.index') }}">Magazine</a></li>
                    @endif
                    <li><a href="{{ route('suppliers.index') }}">Suppliers</a></li>
                    <li><a href="{{ route('contact') }}">Contact us</a></li>
                    <li><a href="{{ route('advertise') }}">Advertise</a></li>
                    <li><a href="{{ route('safe-citizen') }}">Safe Citizen</a></li>
                    @auth
                        {{-- Shared signed-in menu. One source (AccountNav)
                             drives the avatar dropdown, the drawer, the
                             /me tab strip, and this list so the five
                             items and two extras stay identical. --}}
                        @foreach (\App\Support\AccountNav::items() as $accountItem)
                            <li><a href="{{ route($accountItem['route']) }}">{{ $accountItem['label'] }}</a></li>
                        @endforeach
                        @foreach (\App\Support\AccountNav::extrasFor(auth()->user()) as $accountExtra)
                            <li><a href="{{ $accountExtra['url'] }}">{{ $accountExtra['label'] }}</a></li>
                        @endforeach
                        <li>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn ghost">Log out</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ route('login') }}">Sign in</a></li>
                        <li><a href="{{ route('register') }}">Create an account</a></li>
                    @endauth
                </ul>
            </div>
        </section>
    </main>
</x-layouts.public>
