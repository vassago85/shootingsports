<x-layouts.public
    :title="'Resigned from ' . $member->organisation->name"
    :description="'You have been marked as resigned from ' . $member->organisation->name . '.'"
    :robots="'noindex, nofollow'"
>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Membership</p>
                <h1>Thanks — you're resigned.</h1>
                <p>
                    We've marked you as resigned from
                    <strong>{{ $member->organisation->name }}</strong>
                    and told the secretary. Any open invoice has been voided, so nothing is owing.
                </p>
            </div>
        </section>

        <section class="rail">
            <div class="wrap prose">
                <p>
                    Changed your mind? Email the club directly — they can reinstate you at any time.
                </p>
                <p>
                    <a href="{{ route('home') }}">Back to shootingsports.co.za</a>
                </p>
            </div>
        </section>
    </main>
</x-layouts.public>
