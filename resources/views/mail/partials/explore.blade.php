{{-- Siteden üç sayfa: kalemimden / arşiv / etkinlikler --}}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:8px 0 8px;">
<tr>
@foreach ([['writings.index', 'writings'], ['archive.index', 'archive'], ['events.index', 'events']] as [$route, $key])
<td width="33%" valign="top" style="border-top:2px solid #A8864A;background-color:#F3EEE4;padding:14px 14px 16px;">
<a href="{{ lroute($route) }}" target="_blank" rel="noopener" style="display:block;text-decoration:none;">
<span style="display:block;font-family:'Cormorant Garamond', Georgia, serif;font-size:20px;line-height:1.2;color:#17130F;">{{ __('mail.welcome.'.$key) }}</span>
<span style="display:block;margin-top:4px;font-size:12px;line-height:1.45;color:#847969;">{{ __('mail.welcome.'.$key.'_text') }}</span>
</a>
</td>
@unless ($loop->last)
<td width="8" style="width:8px;font-size:0;line-height:0;">&nbsp;</td>
@endunless
@endforeach
</tr>
</table>
