<x-mail::message>
<x-slot:preheader>{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $r->body), 120) }}</x-slot:preheader>
<p class="eyebrow">{{ __('mail.reply.eyebrow') }}</p>
{{-- metin tek HTML bloğu: yazılan "#", "-" gibi işaretler biçime dönüşmez --}}
<div style="font-size:16px;line-height:1.75;color:#4A433A;">{!! str_replace(["\r", "\n"], '', nl2br(e(trim($r->body)))) !!}</div>
@include('mail.partials.signature', ['signoff' => ''])
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:34px 0 0;"><tr><td style="border-left:2px solid #A8864A;background-color:#F3EEE4;padding:16px 20px;"><p style="margin:0 0 6px;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#847969;">{{ __('mail.reply.original', ['date' => $m->created_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i')]) }}</p><p style="margin:0;font-size:14px;line-height:1.65;color:#4A433A;">{!! str_replace(["\r", "\n"], '', nl2br(e(trim($m->body)))) !!}</p></td></tr></table>
<x-slot:subcopy>
{{ __('mail.reply.note') }}
</x-slot:subcopy>
</x-mail::message>
