<x-mail::message>
# Firearm enquiry update

Hi {{ $user->first_name ?? $user->name ?? 'there' }},

You logged an update on your firearm enquiry. We saved it so you can
pick it up again later.

**Status:** {{ $statusLabel }}
@if($update->reference)
**Reference:** {{ $update->reference }}
@endif
**Recorded:** {{ $update->recorded_at?->timezone('Africa/Johannesburg')->format('d M Y H:i') }}

> {{ $update->body }}

<x-mail::button :url="route('me.firearm-enquiries')">
View your enquiry log
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
