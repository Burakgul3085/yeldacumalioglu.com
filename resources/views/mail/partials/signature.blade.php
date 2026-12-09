{{-- İmza: panelde PNG imza varsa görsel, yoksa italik ad --}}
<table cellpadding="0" cellspacing="0" role="presentation" style="margin:26px 0 4px;">
<tr><td style="padding:0;">
<p style="margin:0 0 6px;font-size:15px;color:#4A433A;">{{ $signoff ?? __('mail.common.regards') }}</p>
@if ($sig = App\Support\MailBrand::signature())
<img src="{{ $sig }}" alt="{{ App\Support\MailBrand::siteName() }}" height="56" style="display:block;height:56px;width:auto;border:0;margin:4px 0;">
@endif
<p style="margin:0;font-family:'Cormorant Garamond', Georgia, serif;font-style:italic;font-size:24px;line-height:1.2;color:#17130F;">{{ $name ?? App\Support\MailBrand::siteName() }}</p>
</td></tr>
</table>
