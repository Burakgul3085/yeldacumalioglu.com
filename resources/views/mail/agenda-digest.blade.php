@php
    $d = $day->locale('tr');
    $row = function ($o, bool $small = false) {
        $e = $o->entry;
        $snippet = \Illuminate\Support\Str::limit($e->notesText(), 110);
        $time = $o->isAllDay() ? 'Tüm gün' : $o->startsAt()->format('H.i');
        $end = $o->endsAt() ? '– '.$o->endsAt()->format('H.i') : '';
        $title = $small ? '15px' : '18px';
        return '<tr>'
            .'<td width="86" valign="top" style="width:86px;padding:14px 12px 14px 0;border-bottom:1px solid #E3D8C4;font-family:\'Cormorant Garamond\', Georgia, serif;font-style:italic;font-size:'.($small ? '16px' : '19px').';line-height:1.2;color:#6E1A1F;white-space:nowrap;">'.e($time).($end && ! $small ? '<br><span style="font-size:14px;color:#847969;">'.e($end).'</span>' : '').'</td>'
            .'<td width="4" style="width:4px;padding:0;border-bottom:1px solid #E3D8C4;"><div style="width:3px;height:'.($small ? '22px' : '34px').';margin-top:14px;background-color:'.$e->hex().';border-radius:2px;"></div></td>'
            .'<td valign="top" style="padding:13px 0 13px 14px;border-bottom:1px solid #E3D8C4;">'
            .'<p style="margin:0;font-family:\'Cormorant Garamond\', Georgia, serif;font-size:'.$title.';line-height:1.3;color:#17130F;">'.e($e->title).'</p>'
            .($snippet !== '' && ! $small ? '<p style="margin:4px 0 0;font-size:13px;line-height:1.55;color:#847969;">'.e($snippet).'</p>' : '')
            .'</td></tr>';
    };
@endphp
<x-mail::message>
<x-slot:preheader>Bugün {{ $today->count() }} kayıt: {{ $today->take(3)->map(fn ($o) => $o->entry->title)->implode(', ') }}</x-slot:preheader>
<p class="eyebrow">Ajanda · {{ $d->translatedFormat('j F l') }}</p>
<h1>Günaydın, <em>{{ $name }}</em></h1>
<p>Bugün ajandanızda <strong>{{ $today->count() }} kayıt</strong> var. Güzel bir gün dileriz.</p>
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:8px 0 30px;border-top:1px solid #A8864A;">{!! $today->map(fn ($o) => $row($o))->implode('') !!}</table>
@if ($upcomingDays->isNotEmpty())
<p style="margin:0 0 4px;font-size:11px;font-weight:600;letter-spacing:3px;text-transform:uppercase;color:#A8864A;">Önümüzdeki günler</p>
@foreach ($upcomingDays as $date => $items)
<p style="margin:18px 0 0;font-family:'Cormorant Garamond', Georgia, serif;font-size:17px;color:#4A433A;">{{ \Carbon\CarbonImmutable::parse($date)->locale('tr')->translatedFormat('j F l') }}</p>
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:4px 0 0;">{!! $items->map(fn ($o) => $row($o, true))->implode('') !!}</table>
@endforeach
<p style="margin:0 0 8px;">&nbsp;</p>
@endif
<x-mail::button :url="$url">
Ajandayı aç
</x-mail::button>
<x-slot:subcopy>
Bu sabah özeti yalnızca size gelir ve yalnızca o gün ajandanızda kayıt varsa gönderilir. Ajanda ekranındaki «Sabah özeti» düğmesiyle kapatabilirsiniz.
</x-slot:subcopy>
</x-mail::message>
