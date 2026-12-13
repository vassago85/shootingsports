@props([
    'features',
    'owned' => false,
])

@if ($owned)
    <ul {{ $attributes->class('pro-owned') }} data-test="pro-features-owned">
        @foreach ($features as $feature)
            @continue($feature['every_plan'])
            <li>{{ $feature['pro_summary'] }}</li>
        @endforeach
    </ul>
@else
    @php
        $planDifferences = array_filter($features, fn (array $feature): bool => ! $feature['every_plan']);
        $everyPlan = array_filter($features, fn (array $feature): bool => $feature['every_plan']);
    @endphp
    <table {{ $attributes->class('pro-compare') }} data-test="pro-features-compare">
        <caption class="sr-only">What Free includes compared with Pro</caption>
        <thead>
            <tr>
                <th scope="col">Feature</th>
                <th scope="col">Free</th>
                <th scope="col">Pro</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($planDifferences as $feature)
                <tr @class(['is-at-limit' => $feature['at_limit']]) data-feature="{{ $feature['key'] }}">
                    <th scope="row">{{ $feature['label'] }}</th>
                    <td>
                        @if ($feature['used'] !== null && $feature['limit'] !== null)
                            {{ $feature['used'] }} of {{ $feature['limit'] }} used
                            @if ($feature['at_limit'])
                                <span class="pro-compare-flag">Limit reached</span>
                            @endif
                        @else
                            {{ $feature['free'] }}
                        @endif
                    </td>
                    <td>{{ $feature['pro'] }}</td>
                </tr>
            @endforeach
        </tbody>
        @if ($everyPlan !== [])
            <tbody>
                <tr class="pro-compare-group">
                    <th scope="colgroup" colspan="3">On every plan</th>
                </tr>
                @foreach ($everyPlan as $feature)
                    <tr data-feature="{{ $feature['key'] }}">
                        <th scope="row">{{ $feature['label'] }}</th>
                        <td>{{ $feature['free'] }}</td>
                        <td>{{ $feature['pro'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        @endif
    </table>
@endif
