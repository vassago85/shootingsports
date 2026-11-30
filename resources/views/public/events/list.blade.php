<x-layouts.public
    title="List an event"
    description="Put a match on Shooting Sports. New listings stay off the public calendar until we approve them."
>
    @php
        $submitUrl = route('events.submit');
        $registerUrl = route('register', ['director' => 1, 'redirect' => $submitUrl]);
        $loginUrl = route('login', ['redirect' => $submitUrl]);
    @endphp
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">For match directors</p>
                <h1>List an event</h1>
                <p>Put your match on the national calendar. New listings stay off the public calendar until we approve them, usually within one working day.</p>
                <p style="margin-top:22px;display:flex;flex-wrap:wrap;gap:12px">
                    <a class="btn lime" href="{{ $registerUrl }}">Create a director account</a>
                    <a class="btn ghost on-dark" href="{{ $loginUrl }}">Sign in</a>
                </p>
            </div>
        </section>

        <section class="block">
            <div class="wrap" style="max-width:720px">
                <div class="sec-head">
                    <p class="label">How it works</p>
                    <h2>Three steps</h2>
                </div>
                <ol style="margin:0;padding-left:1.2rem;color:var(--slate);line-height:1.7">
                    <li style="margin-bottom:12px"><b style="color:var(--ink)">Create a free account</b> and tick the match director box so we know which club, range or series you publish for.</li>
                    <li style="margin-bottom:12px"><b style="color:var(--ink)">Already have an account?</b> <a href="{{ $loginUrl }}">Sign in</a> and you will land on the submission form.</li>
                    <li><b style="color:var(--ink)">Submit the match</b> in four short steps — date, match, venue, review. We publish it once a site admin has looked it over.</li>
                </ol>

                <p style="margin-top:28px;color:var(--slate);font-size:14px">
                    Already a club, range or supplier on Shooting Sports?
                    <a href="{{ route('claim') }}">Read about the match director desk</a>
                    for how multi-club directors and federations manage their listings.
                </p>
            </div>
        </section>
    </main>
</x-layouts.public>
