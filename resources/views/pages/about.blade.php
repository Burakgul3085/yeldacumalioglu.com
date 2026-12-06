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

    // Kısaca: kısa biyografi + künye (eski "Basın kiti" adresi buraya yönlenir)
    $bio = trim((string) tr(setting('about.bio')));
    $facts = collect(setting('about.facts', []))
        ->map(fn ($f) => ['label' => tr($f['label'] ?? null), 'value' => tr($f['value'] ?? null), 'href' => null])
        ->filter(fn ($f) => filled($f['label']) && filled($f['value']))->values();
    if ($imprintCount) {
        $facts->push(['label' => __('site.imprints'), 'value' => __('site.about_page.brief_imprints', ['count' => $imprintCount]), 'href' => lroute('imprints.index')]);
    }
    if ($ownCount) {
        $facts->push(['label' => __('site.writings'), 'value' => __('site.about_page.brief_books', ['count' => $ownCount]), 'href' => lroute('writings.index')]);
    }
    $download = storage_url(setting('media.portrait')) ?: storage_url(setting('media.portrait_alt'));
    $files = collect(setting('media.presskit', []))->filter(fn ($f) => filled($f['file'] ?? null))->values();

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

        {{-- Kısaca: alıntılanabilir kısa biyografi ve künye kartı --}}
        @if ($bio !== '' || $facts->isNotEmpty())
            <div id="kisaca" @class(['wrap', 'st-brief', 'is-solo' => $bio === '' || $facts->isEmpty()])>
                @if ($bio !== '')
                    <div class="st-brief-text fade">
                        <span class="label label-gold">{{ __('site.about_page.brief_label') }}</span>
                        <p class="st-brief-bio">{{ $bio }}</p>
                        <div class="st-brief-actions">
                            <button type="button" class="st-brief-copy" data-copy="{{ $bio }}" data-done="{{ __('site.about_page.brief_copied') }}">{{ __('site.about_page.brief_copy') }}</button>
                            @if ($download)
                                <a class="st-brief-link" href="{{ $download }}" download>{{ __('site.about_page.brief_portrait') }}</a>
                            @endif
                            <a class="st-brief-link" href="{{ lroute('contact') }}">{{ __('site.about_page.brief_contact') }}</a>
                        </div>
                        @if ($files->isNotEmpty())
                            <ul class="st-brief-files" aria-label="{{ __('site.about_page.brief_files') }}">
                                @foreach ($files as $f)
                                    <li><a href="{{ storage_url($f['file']) }}" download>
                                        <span class="st-brief-ext">{{ strtoupper(pathinfo($f['file'], PATHINFO_EXTENSION)) }}</span>
                                        <span>{{ tr($f['title'] ?? null) ?: basename($f['file']) }}</span>
                                        <svg viewBox="0 0 12 14" fill="none" stroke="currentColor" aria-hidden="true"><path d="M6 1v9M2 6.5 6 10.5l4-4M1 13h10"/></svg>
                                    </a></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                @if ($facts->isNotEmpty())
                    <aside class="st-brief-card fade" aria-label="{{ __('site.about_page.brief_card') }}">
                        <header>
                            <span class="label">{{ __('site.about_page.brief_card') }}</span>
                            <span class="st-brief-mono" aria-hidden="true">{{ setting('general.monogram', 'YC') }}</span>
                        </header>
                        <strong>{{ $siteName }}</strong>
                        @if ($tagline = tr(setting('general.tagline')))<em>{{ $tagline }}</em>@endif
                        <dl>
                            @foreach ($facts as $f)
                                <div style="--k: {{ $loop->index }}">
                                    <dt>{{ $f['label'] }}</dt>
                                    <dd>@if ($f['href'])<a href="{{ $f['href'] }}">{{ $f['value'] }}</a>@else{{ $f['value'] }}@endif</dd>
                                </div>
                            @endforeach
                        </dl>
                    </aside>
                @endif
            </div>
        @endif

        {{-- Zaman cetveli: tüm dönemler tek bakışta, tıklanınca bölüme iner --}}
        @if ($chapters->isNotEmpty())
            <nav class="wrap sx-ruler" aria-label="{{ __('site.about_page.contents') }}" style="--n: {{ $chapters->count() }}">
                <span class="label label-gold sx-ruler-label">{{ __('site.about_page.contents') }}</span>
                <ol>
                    @foreach ($chapters as $c)
                        <li style="--k: {{ $loop->index }}"><a href="#{{ $c->id }}">
                            <span class="sx-r-p">{{ $c->period }}</span>
                            <i aria-hidden="true"></i>
                            <span class="sx-r-n">{{ $c->roman }}.</span>
                            <span class="sx-r-t">{{ $c->title }}</span>
                        </a></li>
                    @endforeach
                </ol>
            </nav>
        @endif
    </section>

    {{-- ============ Bölümler: solda sabit sahne, sağda akan anlatım ============ --}}
    @if ($chapters->isNotEmpty())
        <section class="sx" data-story style="--n: {{ $chapters->count() }}">
            <div class="wrap sx-grid">
                <div class="sx-stage" aria-hidden="true" data-stage>
                    <div class="sx-stage-in">
                        <div class="sx-type">
                        <div class="sx-head">
                            <span class="sx-count"><b data-stage-num>{{ $chapters->first()->roman }}</b><span>/ {{ roman($chapters->count(), true) }}</span></span>
                            <span class="label">{{ __('site.about_page.chapter') }}</span>
                        </div>

                        <div class="sx-years">
                            @foreach ($chapters as $c)
                                <div @class(['sx-year', 'on' => $loop->first, 'long' => mb_strlen($c->period) > 6]) data-i="{{ $loop->index }}"><span>{{ $c->period }}</span></div>
                            @endforeach
                        </div>
                        <div class="sx-stage-title">
                            @foreach ($chapters as $c)
                                <span @class(['on' => $loop->first]) data-i="{{ $loop->index }}">{{ $c->title }}</span>
                            @endforeach
                        </div>
                        </div>

                        <div class="sx-prints">
                            @foreach ($chapters as $c)
                                @if ($c->photos)
                                    <button type="button" tabindex="-1" @class(['sx-print', 'st-print', 'on' => $loop->first]) data-i="{{ $loop->index }}" data-stage-open="{{ $loop->index }}">
                                        <span class="st-photo"><img src="{{ $c->photos[0]['url'] }}" alt="" loading="lazy" decoding="async"></span>
                                        <span class="st-cap">
                                            <span class="st-cap-t">{{ $c->photos[0]['caption'] ?: $c->title }}</span>
                                            @if ($c->main && $c->meta)
                                                <span class="st-cap-m">{{ $c->meta }}</span>
                                            @endif
                                        </span>
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        <div class="sx-progress"><i data-progress></i>
                            @foreach ($chapters as $c)
                                <span @class(['on' => $loop->first]) data-i="{{ $loop->index }}" style="--k: {{ $loop->index }}"></span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="sx-flow">
                    @foreach ($chapters as $c)
                        <article id="{{ $c->id }}" class="sx-ch" data-chapter data-i="{{ $loop->index }}" data-photo="{{ $c->photos ? 1 : 0 }}">
                            {{-- dar ekranda sahne yerine bölümün kendi dönemi ve fotoğrafı --}}
                            <div class="sx-inline">
                                <span class="sx-inline-n"><i>{{ $c->roman }}.</i><span class="label">{{ __('site.about_page.chapter') }}</span></span>
                                <div class="sx-inline-p">{{ $c->period }}</div>
                            </div>

                            <span class="sx-num"><i>{{ $c->roman }}.</i><span class="label">{{ __('site.about_page.chapter') }} · {{ $c->period }}</span></span>
                            <h2 class="sx-title">{{ $c->title }}</h2>
                            @if ($c->lead)
                                <p class="sx-lead">{{ $c->lead }}</p>
                            @endif
                            @if ($c->detail)
                                <div class="prose dropcap sx-prose">{!! $c->detail !!}</div>
                            @endif
                            @if ($c->quote)
                                <blockquote class="st-quote">
                                    <p>{{ emphasis($c->quote) }}</p>
                                    @if ($c->quoteBy)
                                        <cite class="label">{{ $c->quoteBy }}</cite>
                                    @endif
                                </blockquote>
                            @endif

                            @if ($c->photos)
                                <div class="sx-photos" data-photos='@json($c->photos)'>
                                    <button type="button" class="st-print sx-inline-print" data-open="0" aria-label="{{ __('site.about_page.open_photo') }}">
                                        <span class="st-photo"><img src="{{ $c->photos[0]['url'] }}" alt="{{ $c->photos[0]['caption'] ?: $c->title }}" loading="lazy" decoding="async"></span>
                                        <span class="st-cap">
                                            <span class="st-cap-t">{{ $c->photos[0]['caption'] ?: $c->title }}</span>
                                            @if ($c->main && $c->meta)
                                                <span class="st-cap-m">{{ $c->meta }}</span>
                                            @endif
                                        </span>
                                    </button>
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
