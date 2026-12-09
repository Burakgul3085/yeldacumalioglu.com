<x-mail::message>
<x-slot:preheader>{{ __('mail.contact_received.preheader') }}</x-slot:preheader>
<p class="eyebrow">{{ __('mail.contact_received.eyebrow') }}</p>
<h1>{{ emphasis(__('mail.contact_received.title')) }}</h1>
<p>{{ __('mail.contact_received.greeting', ['name' => $m->name]) }}</p>
<p>{{ __('mail.contact_received.line') }}</p>
@include('mail.partials.details', ['rows' => [
    __('mail.contact_received.topic') => $m->topic,
    __('mail.contact_received.date') => $m->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i'),
    __('mail.contact_received.ref') => '#'.str_pad((string) $m->id, 5, '0', STR_PAD_LEFT),
]])
@include('mail.partials.signature', ['signoff' => __('mail.contact_received.signoff')])
<p class="muted" style="margin-top:34px;">{{ __('mail.contact_received.browse') }}</p>
@include('mail.partials.explore')
<x-slot:subcopy>
{{ __('mail.contact_received.note') }}
</x-slot:subcopy>
</x-mail::message>
