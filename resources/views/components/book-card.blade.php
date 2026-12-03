@props(['book', 'meta' => null])
@php
    $cover = $book->imageUrl('cover', 'medium');
    $color = $book->coverColor();
    $text = is_dark_color($color) ? '#F1E3CC' : '#2A241C';
    $author = $book->people->where('pivot.role', 'author')->pluck('name')->join(', ');
    // Kalınlık: sayfa sayısına göre, kitap genişliğinin %4,5–%15'i
    $thick = round(min(15, max(4.5, ($book->page_count ?: 220) / 19)), 2);
@endphp
<a href="{{ lroute('books.show', $book->slug) }}" {{ $attributes->class(['book', 'fade']) }}>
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
                <small>{{ $author }}</small>
                <b>{{ $book->title }}</b>
                <i>✦</i>
            </span>
            <span class="bk-face bk-pages" aria-hidden="true"></span>
            <span class="bk-face bk-top" aria-hidden="true"></span>
            <span class="bk-face bk-back" aria-hidden="true"></span>
        </span>
        <span class="bk-shadow" aria-hidden="true"></span>
    </span>
    <span class="cap">
        <b>{{ $book->title }}</b>
        <span>{{ $meta ?? collect([$author ?: $book->imprint?->name, $book->published_on?->year])->filter()->join(' · ') }}</span>
    </span>
</a>
