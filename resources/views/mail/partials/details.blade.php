{{-- Etiket / değer satırları (konu, tarih...). Markdown içinde tek HTML bloğu kalsın diye boş satır yok. --}}
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:6px 0 26px;border-top:1px solid #E3D8C4;">
@foreach ($rows as $label => $value)
@continue(blank($value))
<tr>
<td width="34%" valign="top" style="padding:11px 12px 11px 0;border-bottom:1px solid #E3D8C4;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#847969;">{{ $label }}</td>
<td valign="top" style="padding:10px 0;border-bottom:1px solid #E3D8C4;font-size:15px;line-height:1.5;color:#17130F;">{!! $value instanceof \Illuminate\Contracts\Support\Htmlable ? $value->toHtml() : e($value) !!}</td>
</tr>
@endforeach
</table>
