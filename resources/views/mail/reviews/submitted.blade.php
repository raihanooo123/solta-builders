<x-mail::message>
# {{ __('site.mail.review_submitted.heading') }}

<x-mail::table>
| | |
|:--|:--|
| {{ __('site.mail.fields.rating') }} | {{ str_repeat('★', (int) $testimonial->rating) }}{{ str_repeat('☆', 5 - (int) $testimonial->rating) }} ({{ (int) $testimonial->rating }}/5) |
| {{ __('site.mail.fields.published_as') }} | {{ $testimonial->author_name }}{{ $testimonial->author_location ? ', '.$testimonial->author_location : '' }} |
| {{ __('site.mail.fields.reference') }} | {{ $testimonial->lead?->reference ?? '—' }} |
| {{ __('site.mail.fields.service') }} | {{ $testimonial->service?->name ?? '—' }} |
| {{ __('site.mail.fields.photos') }} | {{ $photos }} |
</x-mail::table>

{{ $testimonial->body }}

<x-mail::button :url="$url">
{{ __('site.mail.review_submitted.button') }}
</x-mail::button>

{{ __('site.mail.review_submitted.note') }}
</x-mail::message>
