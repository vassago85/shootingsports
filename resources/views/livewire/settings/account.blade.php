<div>
    <main id="main">
        <section class="page-hero me-hero">
            <div class="wrap">
                <p class="label">My home</p>
                <h1>Settings</h1>
                <div class="me-hero-row">
                    <span class="me-plan {{ $user->isOnTrial() ? 'trial' : ($user->isPro() ? 'pro' : '') }}">{{ $planPill }}</span>
                </div>
            </div>
        </section>

        <x-me-subnav current="settings" />

        <section class="me-section">
            <div class="wrap me-layout">
                <div class="me-col-7">
                    <form wire:submit="saveProfile" class="me-panel enquiry-form" novalidate aria-labelledby="account-heading">
                        <h2 id="account-heading" class="me-panel-title">Account</h2>

                        @if (session('profile-status'))
                            <p class="me-status" role="status" aria-live="polite">{{ session('profile-status') }}</p>
                        @endif

                        <label class="field">
                            <span>Name</span>
                            <input type="text" wire:model="name" required autocomplete="name" maxlength="255" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                            @error('name') <span class="err" id="name-error" role="alert">{{ $message }}</span> @enderror
                        </label>

                        <label class="field">
                            <span>Email</span>
                            <input type="email" wire:model="email" required autocomplete="email" autocapitalize="none" maxlength="255" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            @error('email') <span class="err" id="email-error" role="alert">{{ $message }}</span> @enderror
                        </label>

                        @if (! $user->hasVerifiedEmail())
                            <p class="muted">This email is not verified yet. <a href="{{ route('verification.notice') }}">Resend the link</a>.</p>
                        @endif

                        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="saveProfile">
                            <span wire:loading.remove wire:target="saveProfile">Save account</span>
                            <span wire:loading wire:target="saveProfile">Saving…</span>
                        </button>
                    </form>

                    <form wire:submit="updatePassword" class="me-panel enquiry-form" novalidate aria-labelledby="password-heading">
                        <h2 id="password-heading" class="me-panel-title">Change password</h2>

                        @if (session('password-status'))
                            <p class="me-status" role="status" aria-live="polite">{{ session('password-status') }}</p>
                        @endif

                        <label class="field">
                            <span>Current password</span>
                            <input type="password" wire:model="currentPassword" required autocomplete="current-password" maxlength="255" @error('currentPassword') aria-invalid="true" aria-describedby="current-password-error" @enderror>
                            @error('currentPassword') <span class="err" id="current-password-error" role="alert">{{ $message }}</span> @enderror
                        </label>

                        <label class="field">
                            <span>New password</span>
                            <input type="password" wire:model="password" required autocomplete="new-password" maxlength="255" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            @error('password') <span class="err" id="password-error" role="alert">{{ $message }}</span> @enderror
                        </label>

                        <label class="field">
                            <span>Confirm new password</span>
                            <input type="password" wire:model="passwordConfirmation" required autocomplete="new-password" maxlength="255">
                        </label>

                        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="updatePassword">
                            <span wire:loading.remove wire:target="updatePassword">Change password</span>
                            <span wire:loading wire:target="updatePassword">Changing…</span>
                        </button>
                    </form>
                </div>

                <div class="me-col-5">
                    <section class="me-panel" id="plan" aria-labelledby="plan-heading">
                        <h2 id="plan-heading" class="me-panel-title">Plan</h2>

                        @if (session('status'))
                            <p class="me-status" role="status" aria-live="polite">{{ session('status') }}</p>
                        @endif

                        <p><span class="me-plan {{ $user->isOnTrial() ? 'trial' : ($user->isPro() ? 'pro' : '') }}">{{ $planPill }}</span></p>
                        @if ($planStatus !== null)
                            <p class="muted">{{ $planStatus }}</p>
                        @endif

                        @if ($user->isPro())
                            <h3 class="me-panel-subtitle">{{ $user->isOnTrial() ? 'Your Pro trial includes' : 'Your Pro features' }}</h3>
                            <x-pro-features :features="$proFeatures" owned />
                        @else
                            <h3 class="me-panel-subtitle">What Pro adds</h3>
                            <x-pro-features :features="$proFeatures" />
                        @endif

                        <div class="me-panel-actions">
                            @if ($isPaystackSubscriber)
                                <form method="POST" action="{{ route('me.billing.card') }}">
                                    @csrf
                                    <button type="submit" class="btn ghost">Update card</button>
                                </form>
                                @if ($user->hasActiveSubscription())
                                    <form method="POST" action="{{ route('upgrade.cancel') }}" onsubmit="return confirm('Cancel Pro? You keep Pro until the end of the period you have paid for.')">
                                        @csrf
                                        <button type="submit" class="btn ghost">Cancel Pro</button>
                                    </form>
                                @endif
                            @elseif ($storeManageUrl)
                                <a class="btn ghost" href="{{ $storeManageUrl }}" rel="noopener" target="_blank">Manage in the app store</a>
                            @elseif (! $user->isPro() || $user->isOnTrial())
                                <a class="btn" href="{{ route('upgrade') }}">{{ $proSalesOpen ? 'Upgrade to Pro' : 'Join the waitlist' }}</a>
                            @endif
                        </div>
                    </section>

                    <section class="me-panel" aria-labelledby="more-settings-heading">
                        <h2 id="more-settings-heading" class="me-panel-title">More settings</h2>
                        <ul class="me-link-list">
                            <li><a href="{{ route('settings.notifications') }}">Email preferences</a></li>
                            <li><a href="{{ route('settings.dedicated-status') }}">Dedicated-status tracker</a></li>
                            <li><a href="{{ route('me.firearm-enquiries') }}">Firearm enquiry log</a></li>
                            <li><a href="{{ route('my-memberships') }}">Club memberships and invoices</a></li>
                            <li><a href="{{ route('account.delete') }}">How to delete my account</a></li>
                        </ul>
                    </section>

                    <form method="POST" action="{{ route('logout') }}" class="me-panel">
                        @csrf
                        <button type="submit" class="btn ghost me-logout">Log out</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>
