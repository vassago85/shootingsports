<?php

namespace App\Livewire\Settings;

use App\Enums\SubscriptionSource;
use App\Models\User;
use App\Support\ProFeatures;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * /me/settings: account form (name, email, password) beside the plan
 * card and Log out. Email preferences moved to /me/settings/notifications.
 * Changing the email clears verification and sends a fresh link,
 * because User implements MustVerifyEmail.
 */
class Account extends Component
{
    public string $name = '';

    public string $email = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(): void
    {
        $user = $this->user();

        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
    }

    public function saveProfile(): void
    {
        $user = $this->user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->id)],
        ]);

        $emailChanged = $validated['email'] !== $user->email;

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
            session()->flash('profile-status', 'Saved. We sent a verification link to your new email address.');

            return;
        }

        session()->flash('profile-status', 'Saved.');
    }

    public function updatePassword(): void
    {
        $user = $this->user();

        $this->validate([
            'currentPassword' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required', 'string'],
        ], attributes: [
            'currentPassword' => 'current password',
            'password' => 'new password',
            'passwordConfirmation' => 'password confirmation',
        ]);

        $user->forceFill(['password' => Hash::make($this->password)])->save();

        $this->reset('currentPassword', 'password', 'passwordConfirmation');
        session()->flash('password-status', 'Password changed.');
    }

    #[Layout('components.layouts.public', ['title' => 'Settings'])]
    public function render(): View
    {
        $user = $this->user();
        $source = SubscriptionSource::tryFrom((string) $user->subscription_source);

        return view('livewire.settings.account', [
            'user' => $user,
            'planPill' => $user->planPillLabel(),
            'planStatus' => $user->accountStatusLabel(),
            'isPaystackSubscriber' => $user->paystack_subscription_code !== null && $user->isPro(),
            'storeManageUrl' => $source?->isAppStore() && $user->isPro() ? $source->manageSubscriptionUrl() : null,
            'proSalesOpen' => (bool) config('plans.pro_enabled'),
            'proFeatures' => ProFeatures::for($user),
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
