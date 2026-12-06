@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    // portre: Hikâye portresi → ana portre → ana sayfa karşılama fotoğraflarından biri (ilkinden farklı olanı tercih edilir)
    $heroPhotos = collect(data_get(collect(\App\Models\Page::where('slug', 'ana-sayfa')->value('blocks') ?? [])->firstWhere('type', 'hero'), 'data.photos', []))
        ->pluck('image')->filter()->values();
    $portrait = storage_url(setting('media.portrait_alt')) ?: storage_url(setting('media.portrait')) ?: storage_url($heroPhotos->get(1) ?? $heroPhotos->first());
    $portraitCap = tr(setting('about.portrait_caption'));
    $signature = storage_url(setting('media.signature'));
    $intro = trim((string) tr(setting('about.intro')));
    $closing = tr(setting('about.closing')) ?: __('site.about_page.closing');

    // bölüm verisi: tek yerde hazırlanır, şablon sade kalır
    $chapters = $entries->values()->map(function ($e, $i) {
        $period = (string) $e->t('period');
        $main = $e->imageUrl('image', 'large');
        $gallery = $e->galleryItems();
        $photos = array_values(array_filter([
            $main ? ['url' => $main, 'caption' => $e->t('image_caption')] : null,
            ...$gallery,
        ]));
        $side = match ($e->layout) { 'left' => 'left', 'right' => 'right', default => $i % 2 ? 'left' : 'right' };

        return (object) [
            'n' => $i + 1,
            'roman' => roman($i + 1, true),
            'id' => 'bolum-'.($i + 1),
            'period' => $period,
            'title' => $e->t('title'),
            'lead' => $e->t('body'),
            'detail' => $e->t('detail'),
            'quote' => $e->t('quote'),
            'quoteBy' => $e->quote_by,
            'main' => $main,
            'caption' => $e->t('image_caption'),
            'meta' => $e->image_meta,
            'gallery' => $gallery,
            'photos' => $photos,
            'side' => $side,
            'ghost' => roman($i + 1),   // dönem zaten büyük yazılı; arkada bölüm numarası durur
        ];
    });
@endphp

@section('content')
    {{-- ============ Giriş ============ --}}
    <section @class(['st-hero', 'has-portrait' => $portrait])>
        <div class="wrap st-hero-grid">
            <div class="st-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.about') }}</span></div>
                <h1 class="fade">{{ emphasis(__('site.about')) }}</h1>
                @if ($tagline = tr(setting('general.tagline')))
                    <p class="st-tagline fade">{{ $tagline }}</p>
                @endif
                @if ($intro !== '')
                    <p class="st-intro-text fade">{{ $intro }}</p>
                @endif
            </div>

            @if ($portrait)
                <figure class="st-portrait fade">
                    <span class="st-print">
                        <span class="st-photo"><img src="{{ $portrait }}" alt="{{ $siteName }}" fetchpriority="high"></span>
                        <span class="st-cap">
                            <span class="st-cap-t">{{ $portraitCap ?: $siteName }}</span>
                            @if ($signature)
                                <img class="st-sign" src="{{ $signature }}" alt="" aria-hidden="true">
                            @endif
                        </span>
                    </span>
                </figure>
            @endif
        </div>

        @if ($chapters->isNotEmpty())
            <nav class="wrap" aria-label="{{ __('site.about_page.contents') }}"><div class="st-toc fade">
                <span class="label label-gold st-toc-label">{{ __('site.about_page.contents') }}</span>
                <ol>
                    @foreach ($chapters as $c)
                        <li><a href="#{{ $c->id }}">
                            <span class="st-toc-n">{{ $c->roman }}.</span>
                            <span class="st-toc-p">{{ $c->period }}</span>
                            <span class="st-toc-t">{{ $c->title }}</span>
                        </a></li>
                    @endforeach
                </ol>
            </div></nav>
        @endif
    </section>

    {{-- ============ Bölümler ============ --}}
    @if ($chapters->isNotEmpty())
        <section class="st-chapters" data-story>
            <nav class="st-rail" aria-label="{{ __('site.about_page.chapters') }}" data-rail>
                @foreach ($chapters as $c)
                    <a href="#{{ $c->id }}" data-rail-link="{{ $c->id }}" title="{{ $c->period }} — {{ $c->title }}"><span>{{ $c->roman }}</span></a>
                @endforeach
            </nav>

            <div class="wrap">
                @foreach ($chapters as $c)
                    <article id="{{ $c->id }}" data-chapter @class(['st-ch', 'flip' => $c->side === 'left', 'no-media' => ! $c->photos])>
                        <span class="st-ghost" aria-hidden="true">{{ $c->ghost }}</span>

                        <div class="st-text">
                        <header class="st-head fade">
                            <span class="st-num"><i>{{ $c->roman }}.</i><span class="label">{{ __('site.about_page.chapter') }}</span></span>
                            <div class="st-period">{{ $c->period }}</div>
                            <h2>{{ $c->title }}</h2>
                        </header>

                        <div class="st-body fade">
                            @if ($c->lead)
                                <p class="st-lead">{{ $c->lead }}</p>
                            @endif
                            @if ($c->detail)
                                <div class="prose dropcap st-prose">{!! $c->detail !!}</div>
                            @endif
                            @if ($c->quote)
                                <blockquote class="st-quote">
                                    <p>{{ emphasis($c->quote) }}</p>
                                    @if ($c->quoteBy)
                                        <cite class="label">{{ $c->quoteBy }}</cite>
                                    @endif
                                </blockquote>
                            @endif
                        </div>
                        </div>

                        @if ($c->photos)
                            <div class="st-media fade" data-photos='@json($c->photos)'>
                                @php $first = $c->photos[0]; @endphp
                                <figure class="st-figure">
                                    <button type="button" class="st-print" data-open="0" aria-label="{{ __('site.about_page.open_photo') }}">
                                        <span class="st-photo"><img src="{{ $first['url'] }}" alt="{{ $first['caption'] ?: $c->title }}" loading="lazy" decoding="async"></span>
                                        <span class="st-cap">
                                            <span class="st-cap-t">{{ $first['caption'] ?: $c->title }}</span>
                                            @if ($c->main && $c->meta)
                                                <span class="st-cap-m">{{ $c->meta }}</span>
                                            @endif
                                        </span>
                                    </button>
                                </figure>
                                @if (count($c->photos) > 1)
                                    <div class="st-strip">
                                        <span class="label">{{ __('site.about_page.photos', ['count' => count($c->photos)]) }}</span>
                                        <ul>
                                            @foreach ($c->photos as $k => $p)
                                                @continue($k === 0)
                                                <li><button type="button" data-open="{{ $k }}" aria-label="{{ $p['caption'] ?: __('site.about_page.open_photo') }}">
                                                    <img src="{{ $p['url'] }}" alt="" loading="lazy" decoding="async">
                                                </button></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <dialog class="st-lb" data-lightbox aria-label="{{ __('site.about_page.open_photo') }}">
            <figure>
                <img src="" alt="" data-lb-img>
                <figcaption><span data-lb-cap></span><span class="label" data-lb-count></span></figcaption>
            </figure>
            <button type="button" class="st-lb-close" data-lb-close aria-label="{{ __('site.about_page.close') }}"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor"><path d="M4 4l12 12M16 4L4 16"/></svg></button>
            <button type="button" class="st-lb-nav prev" data-lb-step="-1" aria-label="{{ __('site.about_page.prev') }}"><svg viewBox="0 0 26 10" fill="none" stroke="currentColor"><path d="M26 5H1M5 1L1 5l4 4"/></svg></button>
            <button type="button" class="st-lb-nav next" data-lb-step="1" aria-label="{{ __('site.about_page.next') }}"><x-arrow /></button>
        </dialog>
    @else
        <section class="section"><div class="wrap"><p class="label">{{ __('site.empty') }}</p></div></section>
    @endif

    @if ($quotes->isNotEmpty())
        @include('blocks.quotes', ['data' => ['interval' => 7], 'number' => null, 'anchor' => null])
    @endif

    {{-- ============ Kapanış ============ --}}
    <section class="st-end">
        <div class="wrap-narrow">
            @if ($signature)
                <img class="st-end-sign fade" src="{{ $signature }}" alt="{{ $siteName }}">
            @endif
            <h2 class="fade">{{ emphasis($closing) }}</h2>
            <p class="fade">{{ __('site.about_page.closing_lede') }}</p>
            <div class="st-end-links fade">
                <a href="{{ lroute('writings.index') }}"><span>{{ __('site.writings') }}</span><x-arrow /></a>
                <a href="{{ lroute('imprints.index') }}"><span>{{ __('site.imprints') }}</span><x-arrow /></a>
            </div>
        </div>
    </section>
@endsection
