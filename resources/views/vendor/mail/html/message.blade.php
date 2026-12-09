{{--
    Tüm e-postaların ortak iskeleti (bkz. layout.blade.php).
    Yuvalar: preheader (gelen kutusu önizlemesi), subcopy (kartın altındaki küçük not),
    footer (en alttaki özel not, ör. abonelikten ayrılma).
--}}
<x-mail::layout>
@isset($preheader)
<x-slot:preheader>{{ $preheader }}</x-slot:preheader>
@endisset

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

@isset($footer)
<x-slot:footer>{!! $footer !!}</x-slot:footer>
@endisset
</x-mail::layout>
