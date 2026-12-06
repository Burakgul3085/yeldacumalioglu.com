@extends('layouts.site')

@php
    $color = $imprint->color ?: '#6E1A1F';
    $isLight = ! is_dark_color($color);
    $no = str_pad($number, 2, '0', STR_PAD_LEFT);
    $tags = preg_split('/\s*[·•|,]\s*/u', (string) $imprint->t('tagline'), -1, PREG_SPLIT_NO_EMPTY);
    $desc = $imprint->t('description');
    $story = trim(strip_tags((string) $imprint->t('story'))) !== '' ? $imprint->t('story') : null;
    $site = $imprint->website ? preg_replace('~^(https?://)?(www\.)?~', '', rtrim($imprint->website, '/')) : null;
    $socials = collect($imprint->socials ?? [])->filter(fn ($s) => ! empty($s['url']));
    $total = $books->total();
    // raf: ilk sayfada ilk kitap vitrine çıkar, kalanlar ızgarada
    $featured = $books->onFirstPage() ? $books->first() : null;
    $rest = $featured ? $books->getCollection()->slice(1) : $books->getCollection();
@endphp

@section('content')
<div class="idp" style="--c: {{ $color }}">

    {{-- ============ Giriş: solda künye, sağda yayınevinin cildi ============ --}}
    <section @class(['id-hero', 'is-light' => $isLight])>
        <span class="id-spine" aria-hidden="true"><i></i><i></i></span>
        <span class="id-ghost" aria-hidden="true">{{ $no }}</span>

        <div class="wrap id-grid">
            <div class="id-intro">
                <div class="crumb fade">
                    <a class="label" href="{{ lroute('imprints.index') }}">{{ __('site.imprints') }}</a><span class="label">/</span><span class="label label-gold">No. {{ $no }}</span>
                </div>
                <h1 class="fade">{{ $imprint->name }}</h1>
                @if ($tags)
                    <ul class="id-tags fade">
                        @foreach ($tags as $tag)
                            <li class="label">{{ $tag }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($desc)
                    <div class="id-lede fade">{!! $desc !!}</div>
                @endif

                <dl class="id-facts fade">
                    @if ($imprint->founded_year)
                        <div><dt class="label">{{ __('site.imprint_page.founded') }}</dt><dd>{{ $imprint->founded_year }}</dd></div>
                    @endif
                    @if ($total)
                        <div><dt class="label">{{ __('site.imprint_page.books') }}</dt><dd>{{ $total }}</dd></div>
                    @endif
                    @if ($imprint->editor)
                        <div><dt class="label">{{ __('site.imprint_page.editor') }}</dt><dd class="id-small">{{ $imprint->editor }}</dd></div>
                    @endif
                </dl>

                <div class="id-actions fade">
                    <a class="btn-solid" href="#kitaplik">{{ __('site.imprint_page.to_shelf') }}
                        <svg viewBox="0 0 10 22" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 1v20M1 17l4 4 4-4"/></svg></a>
                    @if ($site)
                        <a class="id-site" href="{{ $imprint->website }}" target="_blank" rel="noopener">
                            <span class="label">{{ __('site.imprint_page.website') }}</span>
                            <span class="id-site-v">{{ $site }} <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg></span>
                        </a>
                    @endif
                    @if ($socials->isNotEmpty())
                        <span class="id-socials">
                            @foreach ($socials as $s)
                                <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ \Illuminate\Support\Str::headline($s['platform'] ?? 'web') }}"><x-social-icon :platform="$s['platform'] ?? 'web'" /></a>
                            @endforeach
                        </span>
                    @endif
                </div>
            </div>

            <div class="id-stage fade" aria-hidden="true">
                <span class="id-halo"></span>
                <x-imprint-book :imprint="$imprint" class="ix-solo id-book" />
                <span class="id-floor"></span>
            </div>
        </div>
    </section>

    {{-- ============ Kitaplık ============ --}}
    <section id="kitaplik" @class(['id-shelf', 'is-empty' => ! $total])>
        <div class="wrap">
            <header class="id-head">
                <div>
                    <span class="label label-gold">{{ __('site.imprint_page.shelf_label') }}@if ($total) · {{ trans_choice('site.books_count', $total, ['count' => $total]) }}@endif</span>
                    <h2>{{ emphasis($total ? __('site.imprint_page.shelf_title') : __('site.imprint_page.empty_title')) }}</h2>
                </div>
                <a class="btn id-all" href="{{ lroute('books.index') }}">{{ __('site.imprint_page.all_books') }} <x-arrow /></a>
            </header>

            @if ($featured)
                @php
                    $fAuthor = $featured->authorNames();
                    $fMeta = collect([$featured->published_on?->year, $featured->format, $featured->page_count ? __('site.imprint_page.pages', ['count' => $featured->page_count]) : null])->filter();
                    $fText = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($featured->t('excerpt') ?: $featured->t('description')))), 340);
                @endphp
                <article class="id-feature">
                    <div class="id-feature-book"><x-book-card :book="$featured" :caption="false" /></div>
                    <div class="id-feature-text fade">
                        <span class="label label-gold">{{ __('site.imprint_page.featured') }}</span>
                        <h3><a href="{{ lroute('books.show', $featured->slug) }}">{{ $featured->title }}</a></h3>
                        @if ($featured->subtitle)
                            <p class="id-sub">{{ $featured->subtitle }}</p>
                        @endif
                        @if ($fAuthor)
                            <p class="id-author">{{ $fAuthor }}</p>
                        @endif
                        @if ($fMeta->isNotEmpty())
                            <ul class="id-meta">
                                @foreach ($fMeta as $m)
                                    <li class="label">{{ $m }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($fText !== '')
                            <p class="id-excerpt">{{ $fText }}</p>
                        @endif
                        <a class="btn" href="{{ lroute('books.show', $featured->slug) }}">{{ __('site.book_view') }} <x-arrow /></a>
                    </div>
                </article>
            @endif

            @if ($rest->isNotEmpty())
                <div class="book-grid id-grid-books">
                    @foreach ($rest as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
            @endif
            <x-pager :paginator="$books" />

            @unless ($total)
                <div class="id-empty fade">
                    <span class="id-empty-shelf" aria-hidden="true">
                        @for ($i = 0; $i < 9; $i++)
                            <i style="--k: {{ $i }}; --h: {{ [72, 88, 64, 94, 80, 70, 90, 76, 84][$i] }}%"></i>
                        @endfor
                    </span>
                    <p>{{ __('site.imprint_page.empty_text', ['name' => $imprint->name]) }}</p>
                </div>
            @endunless
        </div>
    </section>

    {{-- ============ Hikâye ve künye (hikâye girildiyse) ============ --}}
    @if ($story)
        <section class="id-story">
            <div class="wrap id-story-grid">
                <aside class="id-colophon fade">
                    <span class="label label-gold">{{ __('site.imprint_page.colophon') }}</span>
                    <strong>{{ $imprint->name }}</strong>
                    <dl>
                        @if ($imprint->founded_year)<div><dt class="label">{{ __('site.imprint_page.founded') }}</dt><dd>{{ $imprint->founded_year }}</dd></div>@endif
                        @if ($imprint->editor)<div><dt class="label">{{ __('site.imprint_page.editor') }}</dt><dd>{{ $imprint->editor }}</dd></div>@endif
                        @if ($tags)<div><dt class="label">{{ __('site.imprint_page.genres') }}</dt><dd>{{ implode(' · ', $tags) }}</dd></div>@endif
                        @if ($site)<div><dt class="label">{{ __('site.imprint_page.website') }}</dt><dd><a href="{{ $imprint->website }}" target="_blank" rel="noopener">{{ $site }}</a></dd></div>@endif
                    </dl>
                    <span class="id-colophon-mark" aria-hidden="true">✦</span>
                </aside>
                <div>
                    <span class="label label-gold">{{ __('site.imprint_page.story_label') }}</span>
                    <div class="prose dropcap id-prose fade">{!! $story !!}</div>
                </div>
            </div>
        </section>
    @endif

    {{-- ============ Aile: önceki / sonraki ev ve diğer yayınevleri ============ --}}
    @if ($others->isNotEmpty())
        <section class="id-family">
            <div class="wrap">
                @if ($prev && $next)
                    <nav class="id-pn" aria-label="{{ __('site.imprints') }}">
                        <a class="id-pn-prev" href="{{ lroute('imprints.show', $prev->slug) }}" style="--pc: {{ $prev->color }}">
                            <svg viewBox="0 0 26 10" fill="none" stroke="currentColor" aria-hidden="true"><path d="M26 5H1M5 1L1 5l4 4"/></svg>
                            <span><span class="label">{{ __('site.imprint_page.prev') }}</span><b>{{ $prev->name }}</b></span>
                        </a>
                        <span class="id-pn-mid" aria-hidden="true">{{ $no }} / {{ str_pad($others->count() + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <a class="id-pn-next" href="{{ lroute('imprints.show', $next->slug) }}" style="--pc: {{ $next->color }}">
                            <span><span class="label">{{ __('site.imprint_page.next') }}</span><b>{{ $next->name }}</b></span>
                            <x-arrow />
                        </a>
                    </nav>
                @endif

                <div class="id-fam-head">
                    <span class="label label-gold">{{ __('site.imprint_page.family_label') }}</span>
                    <h2>{{ emphasis(__('site.imprint_page.family_title')) }}</h2>
                </div>
                <ul class="id-fam">
                    @foreach ($others as $o)
                        <li style="--k: {{ $loop->index }}">
                            <a href="{{ lroute('imprints.show', $o->slug) }}" class="ix-solo">
                                <x-imprint-book :imprint="$o" :foot="false" :ribbon="false" />
                                <span class="id-fam-name">{{ $o->name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>
@endsection
