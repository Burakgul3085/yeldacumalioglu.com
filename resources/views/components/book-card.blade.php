@props(['book', 'meta' => null])
@php
    $cover = $book->imageUrl('cover', 'medium');
    $color = $book->coverColor();
    $text = $book->imprint?->text_color ?? '#F1E3CC';
@endphp
<a href="{{ lroute('books.show', $book->slug) }}" {{ $attributes->class(['book', 'fade']) }}>
    <div class="cover" style="background:{{ $color }};color:{{ $text }}">
        @if ($cover)
            <img src="{{ $cover }}" alt="{{ $book->title }}" loading="lazy" decoding="async">
        @else
            <div class="face">
                <small>{{ $book->imprint?->name }}</small>
                <h5>{{ $book->title }}</h5>
                <small>{{ $book->people->where('pivot.role', 'author')->pluck('name')->join(', ') }}</small>
            </div>
        @endif
    </div>
    <div class="cap">
        <b>{{ $book->title }}</b>
        <span>{{ $meta ?? collect([$book->people->where('pivot.role', 'author')->pluck('name')->join(', ') ?: $book->imprint?->name, $book->published_on?->year])->filter()->join(' · ') }}</span>
    </div>
</a>
