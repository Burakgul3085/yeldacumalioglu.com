@props(['imprint', 'href' => null, 'foot' => true, 'ribbon' => true])
{{-- Yayınevinin kumaş ciltli kitabı: yayınevi renginde kapak, yaldız çerçeve, kapağa basılı logo.
     Yayınevleri listesi ve detay sayfası aynı cildi kullanır (stil: resources/css/imprints.css). --}}
@php
    $color = $imprint->color ?: '#6E1A1F';
    $dark = is_dark_color($color);
    $logo = $imprint->getFirstMediaUrl('logo');
    $logoDark = $imprint->getFirstMediaUrl('logo_dark');
    $mark = $dark ? ($logoDark ?: $logo) : $logo;
    $cover = $imprint->getFirstMediaUrl('cover', 'large') ?: $imprint->getFirstMediaUrl('cover');
    $tag = $href ? 'a' : 'span';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['ix-book', 'is-light' => ! $dark])->merge(['style' => "--c: {$color}"]) }}>
    <span class="ix-pages"></span>
    @if ($ribbon)
        <span class="ix-ribbon"></span>
    @endif
    <span class="ix-cover">
        @if ($cover)
            <img class="ix-cover-img" src="{{ $cover }}" alt="" loading="lazy" decoding="async">
        @endif
        <span class="ix-foil"></span>
        @if ($mark)
            <span class="ix-mark"><img src="{{ $mark }}" alt="" loading="lazy" decoding="async"></span>
        @else
            <span class="ix-mark ix-mark-text">{{ $imprint->name }}</span>
        @endif
        @if ($foot)
            <span class="ix-cover-foot">{{ $imprint->spineLabel() }}@if ($imprint->founded_year) · {{ $imprint->founded_year }}@endif</span>
        @endif
    </span>
</{{ $tag }}>
