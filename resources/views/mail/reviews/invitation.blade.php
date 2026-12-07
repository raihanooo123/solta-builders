<x-mail::message>
{!! $bodyHtml !!}

<x-mail::button :url="$url">
{{ __('site.mail.review_invitation.button') }}
</x-mail::button>

{{ __('site.mail.review_invitation.personal') }}

{{ config('app.name') }}
</x-mail::message>
