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
            @if ($posts->isEmpty() && $books->isNotEmpty())
                {{-- Vitrin: her kitabın dış yanında künyesi; kitaplar ortada karşılıklı durur --}}
                <div class="pen-vitrine" style="--n: {{ $books->count() }}">
                    @foreach ($books as $book)
                        @php
                            $desc = trim(strip_tags((string) $book->t('description')));
                            $quote = trim(strip_tags((string) $book->t('excerpt')));
                            $links = collect($book->purchase_links ?? [])->filter(fn ($l) => filled($l['url'] ?? null))->take(2);
                            $year = $book->published_on?->year;
                        @endphp
                        <article @class(['pv-item', 'pv-flip' => $loop->odd && $books->count() > 1]) style="--k: {{ $loop->index }}">
                            <x-book-card class="book-feature" style="--k: {{ $loop->index }}" :book="$book" :caption="false" />
                            <div class="pv-info fade">
                                @if ($year)<span class="pv-ghost" aria-hidden="true">{{ $year }}</span>@endif
                                <span class="pv-no"><i>{{ __('site.pen_book') }}</i> {{ roman($loop->iteration) }}@if (filled($book->format))<b>·</b>{{ $book->format }}@endif</span>
                                <span class="pv-rule" aria-hidden="true"></span>
                                <h3 class="pv-title"><a href="{{ lroute('books.show', $book->slug) }}">{{ $book->title }}</a></h3>
                                @if (filled($book->subtitle))<p class="pv-sub">{{ $book->subtitle }}</p>@endif
                                @if ($desc !== '')<p class="pv-desc">{{ \Illuminate\Support\Str::limit($desc, 280) }}</p>@endif
                                @if ($quote !== '')<blockquote class="pv-quote">{{ \Illuminate\Support\Str::limit($quote, 160) }}</blockquote>@endif
                                <dl class="pv-meta">
                                    @if ($book->imprint)<div><dt>{{ __('site.pen_imprint') }}</dt><dd>{{ $book->imprint->name }}</dd></div>@endif
                                    @if ($year)<div><dt>{{ __('site.pen_year') }}</dt><dd>{{ $year }}</dd></div>@endif
                                    @if ($book->page_count)<div><dt>{{ __('site.pen_pages') }}</dt><dd>{{ $book->page_count }}</dd></div>@endif
                                </dl>
                                <div class="pv-links">
                                    <a class="pv-go" href="{{ lroute('books.show', $book->slug) }}">{{ __('site.book_view') }} <x-arrow /></a>
                                    @foreach ($links as $l)
                                        <a class="pv-buy" href="{{ $l['url'] }}" target="_blank" rel="noopener">{{ $l['label'] ?? __('site.pen_buy') }}</a>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                @php
                    $note = tr($data['note'] ?? null);
                    $sign = ($data['signature'] ?? true) ? storage_url(setting('media.signature')) : null;
                @endphp
                @if (filled($note) || $sign)
                    <figure class="pen-sign fade">
                        <span class="ps-orn" aria-hidden="true"><i></i>✦<i></i></span>
                        @if (filled($note))<blockquote class="ps-note">{!! emphasis(e($note)) !!}</blockquote>@endif
                        @if ($sign)<img class="ps-img" src="{{ $sign }}" alt="{{ __('site.footer.signature', ['name' => setting('general.site_name', 'Yelda Cumalıoğlu')]) }}" loading="lazy" decoding="async">@endif
                        <figcaption class="ps-cap">{{ tr($data['note_caption'] ?? null) ?: __('site.pen_signed') }}</figcaption>
                    </figure>
                @endif
            @else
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
            @endif
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('writings.index') }}" @class(['btn', 'btn-center' => $posts->isEmpty()])>{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
