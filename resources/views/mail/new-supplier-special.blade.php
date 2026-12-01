<x-mail::message>
# {{ $provider?->name ?? 'New special' }}

Hi {{ $user->first_name ?? $user->name ?? 'there' }},

A supplier you follow just posted a new special.

## {{ $special->title }}

> {{ $special->body }}

@if ($provider)
<x-mail::button :url="route('suppliers.show', $provider->slug)">
View {{ $provider->name }}
</x-mail::button>
@endif

@if ($special->external_url)
<x-mail::button :url="$special->external_url">
Go to offer
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
