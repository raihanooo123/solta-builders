<x-mail::message>
# {{ __($lead->kind === \App\Enums\LeadKind::Callback ? 'site.mail.lead_received.callback_heading' : 'site.mail.lead_received.heading', ['reference' => $lead->reference]) }}

@if ($lead->kind === \App\Enums\LeadKind::Callback)
{{ __('site.mail.lead_received.callback_intro', ['slot' => $lead->callback_slot]) }}
@endif

<x-mail::table>
| | |
|:--|:--|
| {{ __('site.mail.fields.reference') }} | {{ $lead->reference }} |
| {{ __('site.mail.fields.received') }} | {{ $lead->created_at?->timezone('Europe/London')->format('j F Y, H:i') }} |
| {{ __('site.mail.fields.name') }} | {{ $lead->name }} |
| {{ __('site.mail.fields.email') }} | {{ $lead->email ?? '—' }} |
| {{ __('site.mail.fields.phone') }} | {{ $lead->phone ?? '—' }} |
@if ($lead->callback_slot)
| {{ __('site.mail.fields.callback_slot') }} | {{ $lead->callback_slot }} |
@endif
@if ($lead->preferred_contact_method)
| {{ __('site.mail.fields.preferred_contact') }} | {{ __('site.quote.contact_methods.'.$lead->preferred_contact_method) }} |
@endif
| {{ __('site.mail.fields.customer_type') }} | {{ $lead->customer_type?->getLabel() ?? '—' }} |
| {{ __('site.mail.fields.postcode') }} | {{ $lead->postcode ?? '—' }} |
| {{ __('site.mail.fields.coverage') }} | {{ $lead->coverage_outcome?->getLabel() ?? '—' }}{{ $lead->coverageRule?->label ? ' ('.$lead->coverageRule->label.')' : '' }} |
| {{ __('site.mail.fields.service') }} | {{ $lead->service?->name ?? '—' }} |
@if ($lead->similarProject)
| {{ __('site.mail.fields.similar_project') }} | [{{ $lead->similarProject->title }}]({{ route('projects.show', $lead->similarProject->slug) }}) |
@endif
| {{ __('site.mail.fields.timeframe') }} | {{ $lead->timeframe?->getLabel() ?? '—' }} |
| {{ __('site.mail.fields.budget') }} | {{ $lead->budget_band?->getLabel() ?? '—' }} |
| {{ __('site.mail.fields.estimate') }} | {{ $lead->estimate_low !== null ? __('site.estimate.range', ['low' => '£'.number_format((float) $lead->estimate_low), 'high' => '£'.number_format((float) $lead->estimate_high)]).' ('.collect($lead->estimate_inputs ?? [])->only(['quantity', 'finish', 'extras'])->filter()->map(fn ($v, $k) => $k.': '.(is_array($v) ? implode(', ', $v) : $v))->implode('; ').')' : '—' }} |
| {{ __('site.mail.fields.contact_consent') }} | {{ $lead->contact_consent_at?->timezone('Europe/London')->format('j F Y, H:i') ?? '—' }} |
| {{ __('site.mail.fields.marketing_consent') }} | {{ $lead->marketing_consent_at ? $lead->marketing_consent_at->timezone('Europe/London')->format('j F Y, H:i') : __('site.mail.no') }} |
| {{ __('site.mail.fields.privacy_version') }} | {{ $lead->privacy_notice_version }} |
| {{ __('site.mail.fields.utm') }} | {{ collect(['source' => $lead->utm_source, 'medium' => $lead->utm_medium, 'campaign' => $lead->utm_campaign, 'term' => $lead->utm_term, 'content' => $lead->utm_content])->filter()->map(fn ($v, $k) => "$k: $v")->implode(', ') ?: '—' }} |
| {{ __('site.mail.fields.ip') }} | {{ $lead->ip_address ?? '—' }} |
| {{ __('site.mail.fields.user_agent') }} | {{ $lead->user_agent ?? '—' }} |
</x-mail::table>

## {{ __('site.mail.fields.description') }}

{{ $lead->description }}

@if (count($attachments) > 0)
## {{ __('site.mail.lead_received.files', ['count' => count($attachments)]) }}

@foreach ($attachments as $file)
- [{{ $file['name'] }}]({{ $file['url'] }}) ({{ $file['size'] }})
@endforeach

{{ __('site.mail.lead_received.files_note', ['date' => $expires->timezone('Europe/London')->format('j F Y')]) }}
@endif
</x-mail::message>
