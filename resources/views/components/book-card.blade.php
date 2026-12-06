@props(['book', 'meta' => null, 'caption' => true, 'link' => true])
@php
    $cover = $book->imageUrl('cover', 'medium');
    $color = $book->coverColor();
    $text = is_dark_color($color) ? '#F1E3CC' : '#2A241C';
    $author = $book->people->where('pivot.role', 'author')->pluck('name')->join(', ');
    // Kalınlık: sayfa sayısına göre, kitap genişliğinin %7–%16'sı (sırt yazısı okunur kalsın)
    $thick = round(min(16, max(7, ($book->page_count ?: 220) / 17)), 2);
@endphp
@if ($link)<a href="{{ lroute('books.show', $book->slug) }}" {{ $attributes->class(['book', 'fade']) }}>@else<span {{ $attributes->class(['book', 'fade']) }}>@endif
    <span class="bk-stage" style="--c: {{ $color }}; --t: {{ $text }}; --tk: {{ $thick }}cqw">
        <span class="bk">
            <span class="bk-face bk-front">
                @if ($cover)
                    <img src="{{ $cover }}" alt="{{ $book->title }}" loading="lazy" decoding="async">
                @else
                    <span class="face">
                        <small>{{ $book->imprint?->name }}</small>
                        <span class="h5">{{ $book->title }}</span>
                        <small>{{ $author }}</small>
                    </span>
                @endif
            </span>
            <span class="bk-face bk-spine" aria-hidden="true">
                @if ($author)<span class="sp-author">{{ $author }}</span>@endif
                <span class="sp-title">{{ $book->title }}</span>
                @if ($book->imprint)<span class="sp-mark">{{ $book->imprint->spineLabel() }}</span>@else<span class="sp-mark star">✦</span>@endif
            </span>
            <span class="bk-face bk-pages" aria-hidden="true"></span>
            <span class="bk-face bk-top" aria-hidden="true"></span>
            <span class="bk-face bk-back" aria-hidden="true"></span>
            @if ($cover)
                <span class="bk-face bk-reflect" aria-hidden="true"><img src="{{ $cover }}" alt="" loading="lazy" decoding="async"></span>
            @endif
        </span>
        <span class="bk-shadow" aria-hidden="true"></span>
    </span>
    @if ($caption)
    <span class="cap">
        <b>{{ $book->title }}</b>
        <span>{{ $meta ?? collect([$author ?: $book->imprint?->name, $book->published_on?->year])->filter()->join(' · ') }}</span>
        <i class="cap-more">{{ __('site.book_view') }} <x-arrow /></i>
    </span>
    @endif
@if ($link)</a>@else</span>@endif
