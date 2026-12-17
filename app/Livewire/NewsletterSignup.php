<?php

namespace App\Livewire;

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Footer signup. Stores the address and leaves confirmed_at empty.
 * A filled honeypot or a repeat address gets the same reply as a new
 * one, so the form does not tell a stranger which inboxes are on the list.
 */
class NewsletterSignup extends Component
{
    public string $email = '';

    public string $company_website = '';

    public bool $joined = false;

    public function subscribe(): void
    {
        if (trim($this->company_website) !== '') {
            $this->joined = true;
            $this->email = '';

            return;
        }

        $this->ensureNotRateLimited();

        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        RateLimiter::hit($this->throttleKey());

        NewsletterSubscriber::query()->firstOrCreate(
            ['email' => strtolower($validated['email'])],
            ['source' => 'footer'],
        );

        $this->email = '';
        $this->joined = true;
    }

    protected function ensureNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Too many attempts. Try again in {$seconds} seconds.",
        ]);
    }

    protected function throttleKey(): string
    {
        return 'newsletter|'.request()->ip();
    }

    public function render()
    {
        return view('livewire.newsletter-signup');
    }
}
