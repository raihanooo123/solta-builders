<x-mail::message>
{!! $bodyHtml !!}

<x-mail::panel>
**{{ $serviceName }}**@if ($summary): {{ $summary }}@endif

## {{ $display }}

{{ $vatNote }}
</x-mail::panel>

@if ($breakdown !== [])
**{{ __('site.estimate.breakdown.heading') }}**

@foreach ($breakdown as $part)
- {{ __('site.estimate.breakdown.row', ['label' => $part['label'], 'percent' => $part['percent'], 'low' => \App\Support\Estimator\Estimate::money($part['low']), 'high' => \App\Support\Estimator\Estimate::money($part['high'])]) }}
@endforeach

{{ __('site.estimate.breakdown.note') }}
@endif

{{ $disclaimer }}

<x-mail::button :url="$quoteUrl">
{{ __('site.estimate.email.quote') }}
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
