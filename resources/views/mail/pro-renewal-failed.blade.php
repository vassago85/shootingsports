<x-mail::message>
# Your Pro renewal did not go through

Hi {{ $user->name }},

We could not charge your card for your Shooting Sports Pro renewal. Paystack will try again over the next few days.

@if ($user->plan_expires_at)
Pro stays active until {{ $user->plan_expires_at->format('j M Y') }}. If the payment still fails by then, your account moves to Free. Nothing you saved is deleted.
@endif

To avoid a gap, update the card on your subscription:

<x-mail::button :url="route('me.billing')">
Update card
</x-mail::button>

If you meant to stop Pro, you can ignore this email.
</x-mail::message>
