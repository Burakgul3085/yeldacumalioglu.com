<x-mail::message>
{{ __('mail.confirm.greeting') }}

{{ __('mail.confirm.line', ['site' => $site]) }}

<x-mail::button :url="$url">
{{ __('mail.confirm.button') }}
</x-mail::button>

<x-slot:subcopy>
{{ __('mail.confirm.note') }}
</x-slot:subcopy>
</x-mail::message>
