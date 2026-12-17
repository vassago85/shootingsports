<x-layouts.public
    title="Safe Citizen"
    description="Safe Citizen Campaign is a South African non-profit that defends lawful firearm owners and works for safer communities. Membership is free."
    :canonical="route('safe-citizen')"
    image="{{ asset('images/partners/safe-citizen.png') }}"
    :json-ld="$jsonLd"
>
    <main id="main" class="advocate">
        <section class="advocate-hero">
            <div class="wrap advocate-hero-grid">
                <div>
                    <p class="label">For lawful firearm owners</p>
                    <h1>They fight for the people who shoot.</h1>
                    <p class="lede">
                        Safe Citizen Campaign is a South African non-profit.
                        They stand up for communities that want to be safe, and for the law-abiding people who own firearms.
                        Membership is free.
                    </p>
                    <div class="advocate-actions">
                        <a class="btn lime" href="{{ $site }}" rel="noopener noreferrer" target="_blank">
                            Visit Safe Citizen<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                        <a class="btn ghost on-dark" href="{{ $join }}" rel="noopener noreferrer" target="_blank">
                            Become a member<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    </div>
                </div>
                <img
                    class="advocate-mark"
                    src="{{ asset('images/partners/safe-citizen.png') }}"
                    alt="Safe Citizen badge. Safe citizens. Build safe communities."
                    width="819"
                    height="524"
                >
            </div>
        </section>

        <section class="advocate-identity" aria-label="Organisation details">
            <div class="wrap advocate-identity-grid">
                <div>
                    <p class="label">Registered name</p>
                    <p class="advocate-identity-value">Safe Citizen Campaign</p>
                    <p class="advocate-identity-meta">Non Profit Company</p>
                </div>
                <div>
                    <p class="label">Registration</p>
                    <p class="advocate-identity-value mono">{{ $registration }}</p>
                </div>
                <div>
                    <p class="label">Contact</p>
                    <p class="advocate-identity-value">
                        <a href="mailto:{{ $email }}">{{ $email }}</a>
                    </p>
                </div>
            </div>
        </section>

        <section class="block">
            <div class="wrap">
                <div class="sec-head">
                    <p class="label">In their words</p>
                    <h2>Why they exist</h2>
                </div>
                <div class="advocate-quotes">
                    <blockquote class="advocate-quote">
                        <p>No one should have to live in fear.</p>
                        <footer>Safe Citizen</footer>
                    </blockquote>
                    <blockquote class="advocate-quote">
                        <p>Criminals prefer unarmed victims.</p>
                        <footer>Safe Citizen</footer>
                    </blockquote>
                    <blockquote class="advocate-quote">
                        <p>Every lawful firearm owner in your community makes you safer.</p>
                        <footer>Safe Citizen</footer>
                    </blockquote>
                </div>
            </div>
        </section>

        <section class="block advocate-work">
            <div class="wrap">
                <div class="sec-head">
                    <p class="label">The work</p>
                    <h2>Safer communities, lawful owners</h2>
                </div>
                <p class="advocate-intro">
                    Safe Citizen is a public-safety and civic advocacy organisation.
                    Membership is the general public: people who believe safer neighbourhoods are built by informed citizens working together.
                    Responsible firearm ownership and real competency standards sit inside that wider job.
                </p>
                <div class="advocate-pillars">
                    <article>
                        <h3>Community first</h3>
                        <p>Neighbourhoods and stakeholders working together on practical safety.</p>
                    </article>
                    <article>
                        <h3>Public advocacy</h3>
                        <p>Helping lawful citizens take part in public policy and safety debates.</p>
                    </article>
                    <article>
                        <h3>Education</h3>
                        <p>Informed, responsible firearm ownership and credible competency standards.</p>
                    </article>
                    <article>
                        <h3>Partnership</h3>
                        <p>Constructive work with communities, industry, civil society and government.</p>
                    </article>
                </div>
                <p class="advocate-focus">
                    Their focus is safer communities, stronger public participation, and practical solutions that respect lawful self-defence, accountability and professionalism.
                    Donations fund community outreach, research, political advocacy, media relations and legal action.
                </p>
            </div>
        </section>

        <section class="advocate-close">
            <div class="wrap">
                <p class="label">From the register</p>
                <h2>We list the sport. They do this work.</h2>
                <p>
                    Shooting Sports is an independent calendar and directory.
                    We do not speak for Safe Citizen, and they do not speak for us.
                    This page is here because they stand up for lawful firearm owners in South Africa.
                </p>
                <ul class="advocate-links">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['href'] }}" rel="noopener noreferrer" target="_blank">
                                {{ $link['label'] }}<span class="sr-only"> (opens in a new tab)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <ul class="advocate-socials">
                    @foreach ($socials as $social)
                        <li>
                            <a href="{{ $social['href'] }}" rel="noopener noreferrer" target="_blank">
                                {{ $social['label'] }}<span class="sr-only"> (opens in a new tab)</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </main>
</x-layouts.public>
