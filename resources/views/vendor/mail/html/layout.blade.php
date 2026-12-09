@php
    use App\Support\MailBrand as B;
    $site = B::siteName();
    $tagline = B::tagline();
    $mono = B::monogram(light: true);
    $socials = B::socials();
    $contacts = B::contacts();
    $home = B::home();
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ $site }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.inner-body { width: 100% !important; }
.card-pad { padding: 34px 24px 28px !important; }
.head-pad { padding: 34px 20px 30px !important; }
.foot-pad { padding: 30px 20px !important; }
h1 { font-size: 29px !important; }
}
@media only screen and (max-width: 500px) {
.button { width: 100% !important; text-align: center !important; }
}
</style>
{!! $head ?? '' !!}
</head>
<body style="margin:0;padding:0;background-color:{{ B::PAPER_2 }};">
{{-- gelen kutusundaki önizleme satırı (görünmez) --}}
@isset($preheader)
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:{{ B::PAPER_2 }};opacity:0;">{{ trim(strip_tags($preheader)) }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>
@endisset

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:{{ B::PAPER_2 }};">
<tr>
<td align="center" style="padding:36px 12px 40px;">
<table class="inner-body" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation" style="width:600px;max-width:600px;">

{{-- ÜST BANT: mürekkep zemin, altın monogram, site adı, unvan --}}
<tr>
<td class="head-pad" align="center" style="background-color:{{ B::INK }};padding:44px 40px 38px;text-align:center;">
<a href="{{ $home }}" target="_blank" rel="noopener" style="text-decoration:none;">
@if ($mono)
<img src="{{ $mono }}" width="68" height="68" alt="{{ B::monogramText() }}" style="display:block;margin:0 auto;width:68px;height:68px;border:0;">
@else
<span style="display:inline-block;width:64px;height:64px;line-height:64px;border:1px solid {{ B::GOLD_LIGHT }};border-radius:50%;font-family:{{ B::SERIF }};font-style:italic;font-size:26px;color:{{ B::GOLD_LIGHT }};">{{ B::monogramText() }}</span>
@endif
</a>
<p style="margin:22px 0 0;font-family:{{ B::SERIF }};font-size:21px;line-height:1.3;letter-spacing:5px;text-transform:uppercase;color:#EDE6D6;text-align:center;">
<a href="{{ $home }}" target="_blank" rel="noopener" style="color:#EDE6D6;text-decoration:none;font-family:{{ B::SERIF }};">{{ $site }}</a>
</p>
@if ($tagline)
<p style="margin:8px 0 0;font-family:{{ B::SERIF }};font-style:italic;font-size:16px;line-height:1.4;color:{{ B::GOLD_LIGHT }};text-align:center;">{{ $tagline }}</p>
@endif
</td>
</tr>
{{-- ince altın çizgi --}}
<tr><td style="height:3px;line-height:3px;font-size:0;background-color:{{ B::GOLD }};">&nbsp;</td></tr>

{{-- GÖVDE --}}
<tr>
<td class="card-pad" style="background-color:{{ B::CARD }};padding:50px 52px 42px;">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>

{{-- ALT BÖLÜM: süs, kapanış cümlesi, sosyal medya, iletişim --}}
<tr>
<td class="foot-pad" align="center" style="background-color:{{ B::PAPER }};padding:38px 44px 34px;text-align:center;border-top:1px solid #E3D8C4;">
<img src="{{ B::image('ornament') }}" width="120" height="12" alt="" style="display:block;margin:0 auto 18px;width:120px;height:12px;border:0;">
<p style="margin:0 0 24px;font-family:{{ B::SERIF }};font-style:italic;font-size:20px;line-height:1.4;color:{{ B::TEXT }};text-align:center;">{{ B::motto() }}</p>

@if ($socials)
<table align="center" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 auto 24px;">
<tr>
@foreach ($socials as $s)
<td style="padding:0 6px;">
<a href="{{ $s['url'] }}" target="_blank" rel="noopener" title="{{ $s['label'] }}" style="text-decoration:none;"><img src="{{ $s['icon'] }}" width="38" height="38" alt="{{ $s['label'] }}" style="display:block;width:38px;height:38px;border:0;"></a>
</td>
@endforeach
</tr>
</table>
@endif

<table align="center" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 auto;">
@foreach ($contacts as $c)
<tr>
<td valign="middle" style="padding:4px 8px 4px 0;"><img src="{{ $c['icon'] }}" width="15" height="15" alt="" style="display:block;width:15px;height:15px;border:0;"></td>
<td valign="middle" style="padding:4px 0;font-size:13px;line-height:1.5;color:{{ B::TEXT }};text-align:left;">
@if ($c['url'])
<a href="{{ $c['url'] }}" target="_blank" rel="noopener" style="color:{{ B::TEXT }};text-decoration:none;">{{ $c['text'] }}</a>
@else
{{ $c['text'] }}
@endif
</td>
</tr>
@endforeach
</table>
</td>
</tr>

{{-- EN ALT: bu e-postaya özgü not (ör. abonelikten ayrılma) ve telif --}}
<tr>
<td align="center" style="padding:24px 30px 0;text-align:center;">
@isset($footer)
<p style="margin:0 0 10px;font-size:12px;line-height:1.6;color:{{ B::MUTED }};text-align:center;">{!! $footer !!}</p>
@endisset
<p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;line-height:1.6;color:#A99E8E;text-align:center;">© {{ date('Y') }} {{ $site }}</p>
</td>
</tr>

</table>
</td>
</tr>
</table>
</body>
</html>
