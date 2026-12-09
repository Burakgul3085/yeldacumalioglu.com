<x-mail::message>
<x-slot:preheader>{{ $m->name }}: {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $m->body), 110) }}</x-slot:preheader>
<p class="eyebrow">Siteden yeni mesaj{{ $m->topic ? ' · '.$m->topic : '' }}</p>
<h1>{{ $m->name }}</h1>
@include('mail.partials.details', ['rows' => [
    'E-posta' => new \Illuminate\Support\HtmlString('<a href="mailto:'.e($m->email).'" style="color:#6E1A1F;">'.e($m->email).'</a>'),
    'Telefon' => $m->phone,
    'Kurum' => $m->organization,
    'Konu' => $m->topic,
    'Dil' => $m->locale === 'en' ? 'İngilizce sayfadan' : null,
    'Tarih' => $m->created_at->format('d.m.Y H:i'),
]])
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 8px;"><tr><td style="border-left:2px solid #A8864A;background-color:#F3EEE4;padding:18px 22px;font-size:15px;line-height:1.7;color:#17130F;">{!! str_replace(["\r", "\n"], '', nl2br(e(trim($m->body)))) !!}</td></tr></table>
<x-mail::button :url="url('/yonetim/mesajlar')">
Panelde aç ve yanıtla
</x-mail::button>
<x-slot:subcopy>
Bu e-postayı yanıtlarsanız yanıtınız doğrudan {{ $m->name }} kişisine gider. Panelden yanıtlarsanız yanıt mesajın altında da saklanır.
</x-slot:subcopy>
</x-mail::message>
