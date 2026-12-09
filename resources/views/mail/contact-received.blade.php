<x-mail::message>
{{ __('mail.contact_received.greeting', ['name' => $m->name]) }}

{{ __('mail.contact_received.line', ['date' => $m->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i')]) }}

@if ($m->topic)
*{{ __('mail.contact_received.topic', ['topic' => $m->topic]) }}*
@endif

{{ __('mail.contact_received.signoff') }}<br>
{{ $site }}

<x-slot:subcopy>
{{ __('mail.contact_received.note') }}
</x-slot:subcopy>
</x-mail::message>
