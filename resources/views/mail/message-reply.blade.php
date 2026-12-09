<x-mail::message>
{{-- metin tek satır HTML olarak basılır: yazılan "#", "-" gibi işaretler biçime dönüşmez --}}
<div>{!! str_replace(["\r", "\n"], '', nl2br(e($r->body))) !!}</div>

<p>{{ $site }}</p>

<x-mail::panel>
<div><small>{{ __('mail.reply.original', ['date' => $m->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i')]) }}</small><br>{!! str_replace(["\r", "\n"], '', nl2br(e($m->body))) !!}</div>
</x-mail::panel>

<x-slot:subcopy>
{{ __('mail.reply.note') }}
</x-slot:subcopy>
</x-mail::message>
