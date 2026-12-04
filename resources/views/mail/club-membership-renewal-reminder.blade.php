<x-mail::message>
# Your {{ $member->organisation->name }} membership

Your membership expires on **{{ $member->expires_at?->format('j M Y') }}** — about **{{ $daysUntilExpiry }} days** from now.

@if ($member->member_number)
Member number: **{{ $member->member_number }}**.
@endif

Renew with your club to keep access to events and the register, or let us know you're not renewing.

<x-mail::button :url="$renewalLink">
Renew or resign
</x-mail::button>

@if (filled($member->organisation->membership_eft_instructions))
If you'd rather pay by EFT, here's what the club sent us:

<x-mail::panel>
{{ $member->organisation->membership_eft_instructions }}
</x-mail::panel>
@endif

Questions? Reply to this email and we will put you in touch with the club.
</x-mail::message>
