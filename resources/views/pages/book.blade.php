@extends('layouts.site')

@php
    $c = $book->coverColor();
    $own = (bool) $book->is_own;
    $roles = $book->people->groupBy('pivot.role');
    $year = $book->published_on?->year;
    $hours = $book->page_count ? max(1, (int) round($book->page_count * 1.5 / 60)) : null;
    $desc = filled(trim(strip_tags((string) $book->t('description')))) ? $book->t('description') : null;
    $quote = trim(strip_tags((string) $book->t('excerpt')));
    $story = filled(trim(strip_tags((string) $book->t('story')))) ? $book->t('story') : null;
    $links = collect($book->purchase_links ?? [])->filter(fn ($l) => filled($l['url'] ?? null))->values();
    $tags = $book->tags->pluck('name')->filter();
    $label = collect([$number ? __('site.writings_page.book_no', ['no' => roman($number)]) : null, $book->format])->filter()->join(' · ');
    $callNo = collect([$own ? 'YC' : $book->imprint?->spineLabel(), $year, $number ? roman($number) : null])->filter()->join(' · ');
    $roleKeys = ['author' => 'authors', 'translator' => 'translators', 'illustrator' => 'illustrators', 'editor' => 'editors'];
@endphp

@section('content')
<div class="bdp" style="--c: {{ $c }}">

    {{-- ============ Giriş: solda sahnedeki kitap, sağda iç kapak gibi başlık ============ --}}
    <section class="bd-hero">
        <div class="wrap bd-grid">
            <div class="bd-stage">
                <span class="bd-halo" aria-hidden="true"></span>
                <x-book-card class="book-feature" :book="$book" :caption="false" :link="false" />
            </div>

            <div class="bd-intro">
                <div class="crumb fade">
                    @if ($own)
                        <a class="label" href="{{ lroute('writings.index') }}">{{ __('site.writings') }}</a>
                    @else
                        <a class="label" href="{{ lroute('imprints.index') }}">{{ __('site.imprints') }}</a>
                    @endif
                    @if ($book->imprint)
                        <span class="label">/</span><a class="label label-gold" href="{{ lroute('imprints.show', $book->imprint->slug) }}">{{ $book->imprint->name }}</a>
                    @endif
                </div>
                @if ($label !== '')<span class="bd-kicker fade">{{ $label }}</span>@endif
                <h1 class="fade">{{ $book->title }}</h1>
                @if (filled($book->subtitle))<p class="bd-sub fade">{{ $book->subtitle }}</p>@endif

                @if ($roles->has('author'))
                    <p class="bd-by fade">
                        <span class="label">{{ __('site.book.authors') }}</span>
                        @foreach ($roles['author'] as $p)
                            <span>{{ $p->name }}@if (! $loop->last),@endif</span>
                        @endforeach
                    </p>
                @endif

                <dl class="bd-facts fade">
                    @if ($year)<div><dt class="label">{{ __('site.pen_year') }}</dt><dd>{{ $year }}</dd></div>@endif
                    @if ($book->page_count)<div><dt class="label">{{ __('site.pen_pages') }}</dt><dd>{{ $book->page_count }}</dd></div>@endif
                    @if ($hours)<div><dt class="label">{{ __('site.book_page.reading') }}</dt><dd>{{ __('site.writings_page.hours', ['count' => $hours]) }}</dd></div>@endif
                </dl>

                <div class="bd-actions fade">
                    @foreach ($links->take(3) as $l)
                        <a @class(['btn-solid' => $loop->first, 'bd-buy' => ! $loop->first]) href="{{ $l['url'] }}" target="_blank" rel="noopener">{{ $l['label'] ?? __('site.pen_buy') }} ↗</a>
                    @endforeach
                    <a @class(['btn-solid' => $links->isEmpty(), 'bd-to' => $links->isNotEmpty()]) href="#kunye">{{ __('site.book_page.to_colophon') }}
                        <svg viewBox="0 0 10 22" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 1v20M1 17l4 4 4-4"/></svg></a>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ Kitap hakkında + katalog fişi (künye) ============ --}}
    <section id="kunye" @class(['bd-about', 'is-solo' => ! $desc && $quote === ''])>
        <div class="wrap bd-about-grid">
            @if ($desc || $quote !== '')
                <div class="bd-text">
                    <span class="label label-gold fade">{{ __('site.book_page.about') }}</span>
                    @if ($desc)
                        <div @class(['prose', 'dropcap', 'bd-prose', 'fade', 'is-short' => mb_strlen(trim(strip_tags((string) $desc))) < 420])>{{ safe_html($desc) }}</div>
                    @endif
                    @if ($quote !== '')
                        <figure class="bd-quote fade">
                            <span class="bd-q" aria-hidden="true">“</span>
                            <blockquote>{{ $quote }}</blockquote>
                            <figcaption class="label">{{ __('site.book.excerpt') }} · {{ $book->title }}</figcaption>
                        </figure>
                    @endif
                    @if ($tags->isNotEmpty())
                        <ul class="bd-tags fade" aria-label="{{ __('site.book_page.tags') }}">
                            @foreach ($tags as $t)<li class="label">{{ $t }}</li>@endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- kütüphane katalog fişi --}}
            <aside class="bd-card fade" aria-label="{{ __('site.book_page.colophon') }}">
                <header>
                    <span class="bd-call">{{ $callNo ?: '✦' }}</span>
                    <span class="label">{{ __('site.book_page.catalog') }}</span>
                </header>
                <strong>{{ $book->title }}</strong>
                @if (filled($book->subtitle))<em>{{ $book->subtitle }}</em>@endif
                <dl>
                    @foreach ($roleKeys as $role => $key)
                        @if ($roles->has($role))
                            <div><dt>{{ __('site.book.'.$key) }}</dt><dd>
                                {{ $roles[$role]->pluck('name')->join(', ') }}
                            </dd></div>
                        @endif
                    @endforeach
                    @if ($book->original_title)<div><dt>{{ __('site.book.original') }}</dt><dd><em>{{ $book->original_title }}</em></dd></div>@endif
                    @if ($book->imprint)<div><dt>{{ __('site.book.imprint') }}</dt><dd><a href="{{ lroute('imprints.show', $book->imprint->slug) }}">{{ $book->imprint->name }}</a></dd></div>@endif
                    @if ($book->published_on)<div><dt>{{ __('site.book.published') }}</dt><dd>{{ $book->published_on->translatedFormat('F Y') }}</dd></div>@endif
                    @if ($book->edition)<div><dt>{{ __('site.book.edition') }}</dt><dd>{{ $book->edition }}</dd></div>@endif
                    @if ($book->page_count)<div><dt>{{ __('site.book.pages') }}</dt><dd>{{ $book->page_count }}</dd></div>@endif
                    @if ($book->format)<div><dt>{{ __('site.book.format') }}</dt><dd>{{ $book->format }}</dd></div>@endif
                    @if ($book->isbn)<div><dt>{{ __('site.book.isbn') }}</dt><dd class="bd-mono">{{ $book->isbn }}</dd></div>@endif
                </dl>
                <span class="bd-stamp" aria-hidden="true">
                    <svg viewBox="0 0 120 120">
                        <defs><path id="bd-arc-{{ $book->id }}" d="M60 60m-43 0a43 43 0 1 1 86 0a43 43 0 1 1-86 0"/></defs>
                        <circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width="1.6"/>
                        <circle cx="60" cy="60" r="31" fill="none" stroke="currentColor" stroke-width=".9"/>
                        <text><textPath href="#bd-arc-{{ $book->id }}" startOffset="0">{{ mb_strtoupper($own ? __('site.book_page.stamp') : ($book->imprint?->name ?? setting('general.site_name', 'Yelda Cumalıoğlu')), 'UTF-8') }} ✦ {{ $year ?: '' }} ✦</textPath></text>
                        <text class="bd-stamp-mid" x="60" y="68" text-anchor="middle">{{ $own ? 'YC' : '✦' }}</text>
                    </svg>
                </span>
                <span class="bd-hole" aria-hidden="true"></span>
            </aside>
        </div>
    </section>

    {{-- ============ Kitabın hikâyesi (uzun anlatım) ============ --}}
    @if ($story)
        <section class="bd-story" id="hikaye">
            <div class="wrap bd-story-in">
                <span class="label label-gold fade">{{ __('site.book_page.story') }}</span>
                <div class="prose dropcap bd-story-prose fade">{{ safe_html($story) }}</div>
            </div>
        </section>
    @endif

    {{-- ============ Sıradaki kitap(lar) ve aynı raftan ============ --}}
    @if ($prev || $next || $related->isNotEmpty())
        <section class="bd-more">
            <div class="wrap">
                @if ($prev || $next)
                    <nav @class(['bd-pn', 'is-single' => ! $prev]) aria-label="{{ __('site.books') }}">
                        @foreach (array_filter(['prev' => $prev, 'next' => $next]) as $dir => $b)
                            @php $bNo = $numbers->get($b->id); @endphp
                            <a class="bd-pn-{{ $dir }}" href="{{ lroute('books.show', $b->slug) }}" style="--pc: {{ $b->coverColor() }}">
                                <x-book-card class="bd-pn-book" :book="$b" :caption="false" :link="false" />
                                <span class="bd-pn-text">
                                    <span class="label label-gold">{{ __('site.book_page.'.$dir) }}</span>
                                    <b>{{ $b->title }}</b>
                                    <span class="label">{{ collect([$b->published_on?->year, $b->format])->filter()->join(' · ') }}</span>
                                    @if (filled($pd = trim(strip_tags((string) $b->t('description')))))
                                        <i class="bd-pn-desc">{{ \Illuminate\Support\Str::limit($pd, 190) }}</i>
                                    @endif
                                    <span class="bd-pn-go" aria-hidden="true"><x-arrow /></span>
                                </span>
                                <span class="bd-pn-no" aria-hidden="true">{{ $bNo ? roman($bNo) : $b->published_on?->year }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif

                @if ($related->isNotEmpty())
                    <header class="bd-more-head fade">
                        <h2>{{ emphasis($own ? __('site.book_page.own_more') : __('site.book_page.house_more')) }}</h2>
                        @if ($own)
                            <a class="btn" href="{{ lroute('writings.index') }}">{{ __('site.book_page.all_own') }} <x-arrow /></a>
                        @elseif ($book->imprint)
                            <a class="btn" href="{{ lroute('imprints.show', $book->imprint->slug) }}">{{ __('site.book_page.house_all', ['name' => $book->imprint->name]) }} <x-arrow /></a>
                        @endif
                    </header>
                    <div class="book-grid bd-related">
                        @foreach ($related as $b)
                            <x-book-card :book="$b" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
