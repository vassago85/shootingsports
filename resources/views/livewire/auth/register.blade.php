<div>
    <main id="main">
        <section class="page-hero">
            <div class="wrap">
                <p class="label">Sign up</p>
                <h1>Create your account</h1>
                <p>One login for shooters, match directors, clubs, series and suppliers. Tick what applies. You can be any combination of them. Every account is free.</p>
            </div>
        </section>
        <section class="block">
            <div class="wrap" style="max-width:560px">
                <form wire:submit="register" class="enquiry-form" novalidate>
                    {{-- Honeypot: hidden from humans, bots often fill it. --}}
                    <div class="hp" aria-hidden="true">
                        <label for="register_company_website">Company website</label>
                        <input type="text" id="register_company_website" wire:model="companyWebsite" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- Basics first: name, email and password are all
                         a shooter needs. Anything beyond that is a
                         role choice on the step below. --}}
                    <div class="reg-step">
                        <p class="reg-step-label"><span class="reg-step-num">1</span> Your account</p>
                        <label class="field">
                            <span>Your name</span>
                            <input type="text" wire:model="name" required autofocus autocomplete="name" maxlength="120">
                            @error('name') <span class="err">{{ $message }}</span> @enderror
                        </label>
                        <label class="field">
                            <span>Email</span>
                            <input type="email" wire:model="email" required autocomplete="email" maxlength="255">
                            @error('email') <span class="err">{{ $message }}</span> @enderror
                        </label>
                        <label class="field">
                            <span>Password (min 8 characters)</span>
                            <input type="password" wire:model="password" required autocomplete="new-password" maxlength="255">
                            @error('password') <span class="err">{{ $message }}</span> @enderror
                        </label>
                        <label class="field">
                            <span>Confirm password</span>
                            <input type="password" wire:model="password_confirmation" required autocomplete="new-password" maxlength="255">
                        </label>
                    </div>

                    {{-- Roles are optional. A plain shooter never
                         touches this section. --}}
                    <div class="reg-step">
                        <p class="reg-step-label"><span class="reg-step-num">2</span> What do you plan to do? <span class="reg-step-optional">(optional)</span></p>

                    <div class="prefs-form">
                        <div class="prefs-row">
                            <label>
                                <input type="checkbox" wire:model.live="wants_md">
                                <div>
                                    <b>Match director, club or series admin</b>
                                    <p>Submit matches for a club or series. Confirm your email, then send the match in. It stays off the calendar until we approve it.</p>
                                </div>
                            </label>
                        </div>

                        @if ($wants_md)
                            <label class="field" style="margin:-4px 0 0 34px">
                                <span>Which club, range, series or host will you publish for? *</span>
                                <textarea wire:model="host_hint" rows="3" maxlength="500" placeholder="e.g. Pretoria Rifle &amp; Pistol Club. I run the Wednesday IPSC shoots."></textarea>
                                <small style="color:var(--slate);font-size:12px;display:block;margin-top:4px">
                                    You will use this on the next step, when you enter the match.
                                </small>
                                @error('host_hint') <span class="err">{{ $message }}</span> @enderror
                            </label>
                        @endif

                        <div class="prefs-row">
                            <label>
                                <input type="checkbox" wire:model.live="wants_supplier">
                                <div>
                                    <b>Supplier / industry business</b>
                                    <p>Gunsmith, dealer, ammunition, optics, safes, instructor. Anything in the shooting industry. We email a confirmation link, then you fill in your listing.</p>
                                </div>
                            </label>
                        </div>

                        @if ($wants_supplier)
                            <label class="field" style="margin:-4px 0 0 34px">
                                <span>Business name *</span>
                                <input type="text" wire:model="business_name" maxlength="160" autocomplete="organization" placeholder="e.g. Delmas Gun Shop">
                                @error('business_name') <span class="err">{{ $message }}</span> @enderror
                            </label>
                        @endif
                    </div>
                    </div>

                    <p style="margin-top:18px;color:var(--slate);font-size:0.92rem">
                        By creating an account you agree to the
                        <a href="{{ route('terms') }}" style="text-decoration:underline">Terms of Use</a>
                        and
                        <a href="{{ route('privacy') }}" style="text-decoration:underline">Privacy &amp; POPIA</a> notice.
                    </p>

                    @if (config('plans.pro_enabled'))
                        <p style="margin-top:8px;color:var(--slate);font-size:0.88rem">
                            You'll get a Free account. When you're ready, you can start a 30-day Pro trial (no card) from
                            <a href="{{ route('upgrade') }}" style="text-decoration:underline">Upgrade</a>.
                        </p>
                    @endif

                    @if ($turnstileSiteKey = \App\Support\Turnstile::siteKey())
                        <div
                            class="cf-turnstile"
                            data-sitekey="{{ $turnstileSiteKey }}"
                            data-callback="registerTurnstile"
                            wire:ignore
                        ></div>
                        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                        <script>
                            function registerTurnstile(token) {
                                @this.set('turnstileResponse', token)
                            }
                        </script>
                    @endif
                    @error('turnstileResponse') <p class="err">{{ $message }}</p> @enderror

                    <button type="submit" class="btn" style="margin-top:6px" wire:loading.attr="disabled" wire:target="register">
                        <span wire:loading.remove wire:target="register">Create account</span>
                        <span wire:loading wire:target="register">Creating…</span>
                    </button>
                </form>

                <p style="margin-top:22px;color:var(--slate)">
                    Already have an account?
                    <a href="{{ route('login') }}" style="text-decoration:underline">Sign in</a>.
                </p>
            </div>
        </section>
    </main>
</div>
