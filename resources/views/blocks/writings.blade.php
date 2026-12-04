@php
    $books = ($data['show_books'] ?? true)
        ? \App\Models\Book::published()->where('is_own', true)->with(['media', 'imprint', 'people'])->orderBy('published_on')->limit(2)->get()
        : collect();
    $posts = \App\Models\Post::published()->orderByDesc('is_featured')->orderByDesc('published_at')->limit((int) ($data['posts'] ?? 3) ?: 3)->get();
@endphp
@if ($books->isNotEmpty() || $posts->isNotEmpty())
    <section class="section" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div @class(['pen', 'no-essays' => $posts->isEmpty()])>
                @foreach ($books as $book)
                    <x-book-card class="book-feature" style="--k: {{ $loop->index }}" :book="$book" :meta="collect([$book->imprint?->name, $book->published_on?->year])->filter()->join(' · ')" />
                @endforeach
                @if ($posts->isNotEmpty())
                    <div class="essay-list fade" @if ($books->isEmpty()) style="grid-column:1/-1" @endif>
                        <span class="label">{{ __('site.writings') }}</span>
                        @foreach ($posts as $post)
                            <a href="{{ lroute('writings.show', $post->slug) }}">
                                <span class="label">{{ collect([$post->category, $post->published_at?->translatedFormat('Y')])->filter()->join(' · ') }}</span>
                                <h6>{{ $post->t('title') }}</h6>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('writings.index') }}" @class(['btn', 'btn-center' => $posts->isEmpty()])>{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
