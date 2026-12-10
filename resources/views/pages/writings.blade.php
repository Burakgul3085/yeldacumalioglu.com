@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $sign = storage_url(setting('media.signature'));
    $pagesTotal = (int) $ownBooks->sum('page_count');
    $firstYear = $ownBooks->pluck('published_on')->filter()->min()?->year;
    // yığında en yeni kitap üstte durur
    $stack = $ownBooks->reverse()->values();
@endphp

@section('content')
<div class="kw">

    {{-- ============ Giriş: solda başlık ve sayılar, sağda masadaki kitap yığını ve imza ============ --}}
    <section class="kw-hero">
        <div class="wrap kw-hero-grid">
            <div class="kw-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.writings') }}</span></div>
                <h1 class="fade">{{ emphasis(page_text('writings', 'title')) }}</h1>
                <p class="kw-lede fade">{{ page_text('writings', 'lede') }}</p>

                @if ($ownBooks->isNotEmpty())
                    <dl class="kw-stats fade">
                        <div><dt class="label">{{ __('site.writings_page.books') }}</dt><dd>{{ $ownBooks->count() }}</dd></div>
                        @if ($pagesTotal)
                            <div><dt class="label">{{ __('site.writings_page.pages') }}</dt><dd>{{ number_format($pagesTotal, 0, ',', '.') }}</dd></div>
                        @endif
                        @if ($firstYear)
                            <div><dt class="label">{{ __('site.writings_page.since') }}</dt><dd>{{ $firstYear }}</dd></div>
                        @endif
                    </dl>
                    <a class="btn-solid kw-down fade" href="#eserler">{{ __('site.writings_page.to_works') }}
                        <svg viewBox="0 0 10 22" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 1v20M1 17l4 4 4-4"/></svg></a>
                @endif
            </div>

            <div class="kw-desk fade">
                @if ($sign)
                    <img class="kw-sign" src="{{ $sign }}" alt="{{ $siteName }}" decoding="async">
                @endif
                {{-- dolma kalem: yığının üstünde yatar --}}
                <svg class="kw-pen" viewBox="0 0 392 40" aria-hidden="true">
                    <path class="kw-pen-body" d="M15 6H152V34H15A14 14 0 0 1 15 6Z"/>
                    <path class="kw-pen-body" d="M160 7H300L306 9.5V30.5L300 33H160Z"/>
                    <path class="kw-pen-grip" d="M306 10.5L336 13.5V26.5L306 29.5Z"/>
                    <path class="kw-pen-shine" d="M15 9H152V15H8.5A13 13 0 0 1 15 9ZM160 10H300V15H160Z"/>
                    <rect class="kw-pen-gold" x="152" y="5" width="8" height="30" rx="1"/>
                    <rect class="kw-pen-gold" x="296" y="8" width="4" height="24"/>
                    <path class="kw-pen-nib" d="M336 12.5C352 13.5 370 17 388 20C370 23 352 26.5 336 27.5Z"/>
                    <path class="kw-pen-slit" d="M349 20H386"/>
                    <circle class="kw-pen-hole" cx="347" cy="20" r="1.8"/>
                    <path class="kw-pen-clip" d="M22 3.5H128Q137 3.5 137 10"/>
                    <circle class="kw-pen-gold" cx="24" cy="3.5" r="2.6"/>
                </svg>
                @if ($stack->isNotEmpty())
                    <ol class="kw-stack" style="--n: {{ $stack->count() - 1 }}" aria-label="{{ __('site.writings_page.works_label') }}">
                        @foreach ($stack as $b)
                            @php $c = $b->coverColor(); @endphp
                            <li style="--c: {{ $c }}; --k: {{ $loop->index }}; --w: {{ [88, 96, 82, 92, 86][$loop->index % 5] }}%; --x: {{ [0, -3, 4, -2, 3][$loop->index % 5] }}%"
                                @class(['is-light' => ! is_dark_color($c)])>
                                <a href="#kitap-{{ $b->slug }}">
                                    <span class="kw-sp-band" aria-hidden="true"></span>
                                    <span class="kw-sp-title">{{ $b->title }}</span>
                                    <span class="kw-sp-year">{{ $b->published_on?->year }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <span class="kw-desk-line" aria-hidden="true"></span>
            </div>
        </div>
    </section>

    {{-- ============ Eserler: her kitap kendi bölümünde; aralarında zaman ipliği ============ --}}
    @if ($ownBooks->isNotEmpty())
        <section class="kw-works" id="eserler">
            <div class="wrap">
                <header class="kw-head fade">
                    <span class="label label-gold">{{ __('site.writings_page.works_label') }}</span>
                    <h2>{{ emphasis(__('site.writings_page.works_title')) }}</h2>
                </header>

                <div class="kw-thread">
                    @foreach ($ownBooks as $book)
                        @php
                            $year = $book->published_on?->year;
                            $desc = $book->t('description');
                            $quote = trim(strip_tags((string) $book->t('excerpt')));
                            $links = collect($book->purchase_links ?? [])->filter(fn ($l) => filled($l['url'] ?? null));
                            $hours = $book->page_count ? max(1, (int) round($book->page_count * 1.5 / 60)) : null;
                            $c = $book->coverColor();
                        @endphp
                        <article id="kitap-{{ $book->slug }}" @class(['kw-work', 'is-flip' => $loop->even]) style="--c: {{ $c }}; --k: {{ $loop->index }}">
                            <span class="kw-node" aria-hidden="true"><b>{{ $year ?: '✦' }}</b></span>

                            <div class="kw-book">
                                <span class="kw-glow" aria-hidden="true"></span>
                                <x-book-card class="book-feature" :book="$book" :caption="false" />
                            </div>

                            <div class="kw-info fade">
                                <span class="kw-no">{{ __('site.writings_page.book_no', ['no' => roman($loop->iteration)]) }}@if (filled($book->format))<b>·</b>{{ $book->format }}@endif</span>
                                <h3><a href="{{ lroute('books.show', $book->slug) }}">{{ $book->title }}</a></h3>
                                @if (filled($book->subtitle))<p class="kw-sub">{{ $book->subtitle }}</p>@endif
                                <span class="kw-rule" aria-hidden="true"></span>
                                @if (filled(strip_tags((string) $desc)))<div class="kw-desc">{{ safe_html($desc) }}</div>@endif
                                @if ($quote !== '')<blockquote class="kw-quote">{{ \Illuminate\Support\Str::limit($quote, 220) }}</blockquote>@endif
                                <dl class="kw-meta">
                                    @if ($book->imprint)<div><dt>{{ __('site.pen_imprint') }}</dt><dd><a href="{{ lroute('imprints.show', $book->imprint->slug) }}">{{ $book->imprint->name }}</a></dd></div>@endif
                                    @if ($year)<div><dt>{{ __('site.pen_year') }}</dt><dd>{{ $year }}</dd></div>@endif
                                    @if ($book->page_count)<div><dt>{{ __('site.pen_pages') }}</dt><dd>{{ $book->page_count }}</dd></div>@endif
                                    @if ($hours)<div><dt>{{ __('site.writings_page.reading') }}</dt><dd>{{ __('site.writings_page.hours', ['count' => $hours]) }}</dd></div>@endif
                                </dl>
                                <div class="kw-links">
                                    <a class="kw-go" href="{{ lroute('books.show', $book->slug) }}">{{ __('site.book_view') }} <x-arrow /></a>
                                    @foreach ($links->take(3) as $l)
                                        <a class="kw-buy" href="{{ $l['url'] }}" target="_blank" rel="noopener">{{ $l['label'] ?? __('site.pen_buy') }} ↗</a>
                                    @endforeach
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ Yazılar (yalnızca yazı varsa) ============ --}}
    @if ($posts->isNotEmpty())
        <section class="kw-essays">
            <div class="wrap">
                <header class="kw-head fade">
                    <span class="label label-gold">{{ __('site.writings_page.essays_label') }}</span>
                    <h2>{{ emphasis(__('site.writings_page.essays_title')) }}</h2>
                </header>
                <ol class="kw-list">
                    @foreach ($posts as $post)
                        <li class="fade" style="--k: {{ $loop->index % 6 }}">
                            <a href="{{ lroute('writings.show', $post->slug) }}">
                                <span class="kw-l-no" aria-hidden="true">{{ str_pad($posts->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="kw-l-body">
                                    <span class="label">{{ collect([$post->category, $post->published_at?->translatedFormat('j F Y')])->filter()->join(' · ') }}</span>
                                    <b>{{ $post->t('title') }}</b>
                                    @if ($post->t('excerpt'))<i>{{ $post->t('excerpt') }}</i>@endif
                                </span>
                                <span class="kw-l-side">
                                    <span class="label">{{ __('site.min_read', ['count' => $post->readingMinutes()]) }}</span>
                                    <x-arrow />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <x-pager :paginator="$posts" />
            </div>
        </section>
    @endif

    {{-- ============ Kapanış: yazarın imzası, altbilgiye bitişik ============ --}}
    <section class="kw-close">
        <div class="wrap">
            <figure class="kw-sign-end fade">
                <span class="kw-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <blockquote>{{ emphasis(__('site.writings_page.close_note')) }}</blockquote>
                <figcaption class="label">{{ __('site.pen_signed') }}</figcaption>
            </figure>
        </div>
    </section>
</div>
@endsection
