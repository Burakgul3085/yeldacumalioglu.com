@php
    $d = $o->date->locale('tr');
    $hex = $e->hex();
    $notes = str_replace(["\r", "\n"], '', $e->notesHtml());
    $repeat = $e->isRepeating() ? \App\Models\AgendaEntry::REPEATS[$e->repeat] : null;
@endphp
<x-mail::message>
<x-slot:preheader>{{ $lead }} {{ $e->title }} · {{ \App\Mail\AgendaReminderMail::whenLabel($o) }}</x-slot:preheader>
<p class="eyebrow">Ajanda · Hatırlatma</p>
<h1>{{ $e->title }}</h1>
<p style="margin:0 0 26px;font-family:'Cormorant Garamond', Georgia, serif;font-style:italic;font-size:21px;line-height:1.4;color:#6E1A1F;">{{ $lead }}</p>
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 28px;background-color:#F3EEE4;border-top:3px solid {{ $hex }};"><tr><td width="104" align="center" valign="middle" style="width:104px;padding:20px 8px 18px;border-right:1px solid #E3D8C4;text-align:center;"><p style="margin:0;font-size:11px;font-weight:600;letter-spacing:3px;text-transform:uppercase;color:#A8864A;text-align:center;">{{ $d->translatedFormat('F') }}</p><p style="margin:2px 0 0;font-family:'Cormorant Garamond', Georgia, serif;font-size:52px;font-weight:500;line-height:1;color:#17130F;text-align:center;">{{ $d->day }}</p></td><td valign="middle" style="padding:18px 22px;"><p style="margin:0;font-family:'Cormorant Garamond', Georgia, serif;font-size:22px;line-height:1.25;color:#17130F;">{{ $d->translatedFormat('l') }}, {{ $d->translatedFormat('j F Y') }}</p><p style="margin:6px 0 0;font-size:14px;letter-spacing:.5px;color:#4A433A;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background-color:{{ $hex }};margin-right:8px;vertical-align:1px;"></span>{{ $o->timeLabel() }}@if ($repeat) <span style="color:#847969;">· {{ $repeat }}</span>@endif</p></td></tr></table>
@if ($notes !== '')
<p style="margin:0 0 10px;font-size:11px;font-weight:600;letter-spacing:3px;text-transform:uppercase;color:#847969;">Notunuz</p>
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 14px;"><tr><td style="border-left:2px solid #A8864A;padding:4px 0 4px 20px;font-size:15px;line-height:1.7;color:#17130F;">{!! $notes !!}</td></tr></table>
@endif
<x-mail::button :url="$url">
Ajandada aç
</x-mail::button>
<x-slot:subcopy>
Bu e-postayı yalnızca siz alırsınız; ajandanız siteyi ziyaret edenlere görünmez. Hatırlatıcıları kaydı açıp «E-postayla hatırlat» bölümünden değiştirebilirsiniz.
</x-slot:subcopy>
</x-mail::message>
