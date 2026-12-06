@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    // yayınevi verisi tek yerde hazırlanır: renk, okunur yazı rengi, logolar
    $houses = $imprints->values()->map(function ($m, $i) {
        $color = $m->color ?: '#6E1A1F';
        $logo = $m->getFirstMedia('logo');

        return (object) [
            'm' => $m,
            'no' => str_pad($i + 1, 2, '0', STR_PAD_LEFT),
            'id' => 'yayinevi-'.$m->slug,
            'url' => lroute('imprints.show', $m->slug),
            'color' => $color,
            'dark' => is_dark_color($color),
            'year' => $m->founded_year,
            'tagline' => $m->t('tagline'),
            'desc' => $m->t('description'),
            'books' => (int) $m->books_count,
            'logo' => $m->getFirstMediaUrl('logo'),
            'logoDark' => $m->getFirstMediaUrl('logo_dark'),
            'logoH' => logo_height($logo, 66, 34, 96),
            'cover' => $m->getFirstMediaUrl('cover', 'large') ?: $m->getFirstMediaUrl('cover'),
            'spine' => $m->spineLabel(),
            'h' => max(70, min(100, (int) round(($m->spine_height ?: 130) / 1.5))),
            'site' => $m->website ? preg_replace('~^(https?://)?(www\.)?~', '', rtrim($m->website, '/')) : null,
        ];
    });
    $totalBooks = $houses->sum('books');
    $since = $houses->pluck('year')->filter(fn ($y) => is_numeric($y))->min();
@endphp

@section('content')
    {{-- ============ Giriş: solda başlık, sağda yayınevlerinin renk rafı ============ --}}
    <section class="ih">
        <div class="wrap ih-grid">
            <div class="ih-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.imprints') }}</span></div>
                <h1 class="fade">{{ emphasis(__('site.imprints_page.title')) }}</h1>
                <p class="ih-lede fade">{{ __('site.imprints_page.lede', ['count' => $houses->count()]) }}</p>

                @if ($houses->isNotEmpty())
                    <dl class="ih-stats fade">
                        <div><dt class="label">{{ __('site.imprints_page.houses') }}</dt><dd>{{ $houses->count() }}</dd></div>
                        @if ($totalBooks)
                            <div><dt class="label">{{ __('site.imprints_page.books') }}</dt><dd>{{ $totalBooks }}</dd></div>
                        @endif
                        @if ($since)
                            <div><dt class="label">{{ __('site.imprints_page.since') }}</dt><dd>{{ $since }}</dd></div>
                        @endif
                    </dl>
                @endif
            </div>

            @if ($houses->isNotEmpty())
                <nav class="ih-shelf" aria-label="{{ __('site.imprints') }}" style="--n: {{ $houses->count() }}">
                    <ol>
                        @foreach ($houses as $h)
                            <li style="--c: {{ $h->color }}; --h: {{ $h->h }}%; --k: {{ $loop->index }}" @class(['is-light' => ! $h->dark])>
                                <a href="#{{ $h->id }}">
                                    <span class="ih-sp-band" aria-hidden="true"></span>
                                    <span class="ih-sp-name">{{ $h->spine }}</span>
                                    <span class="ih-sp-no" aria-hidden="true">{{ $h->no }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                    <span class="ih-shelf-board" aria-hidden="true"></span>
                    <span class="label ih-shelf-hint" aria-hidden="true">{{ __('site.imprints_page.hint') }}</span>
                </nav>
            @endif
        </div>
    </section>

    {{-- ============ Yayınevleri: her biri kendi renginde bir cilt ============ --}}
    <section class="ix">
        <div class="wrap">
            @forelse ($houses as $h)
                <article id="{{ $h->id }}" @class(['ix-row', 'is-light' => ! $h->dark]) style="--c: {{ $h->color }}">
                    <span class="ix-wash" aria-hidden="true"></span>

                    <div class="ix-head fade">
                        <div class="ix-no">
                            <span aria-hidden="true">{{ $h->no }}</span>
                            @if ($h->year)
                                <i class="label label-gold">{{ __('site.imprints_page.founded', ['year' => $h->year]) }}</i>
                            @endif
                        </div>
                        <h2><a href="{{ $h->url }}" class="ix-link">{{ $h->m->name }}</a></h2>
                        @if ($h->tagline)
                            <ul class="ix-tags">
                                @foreach (preg_split('/\s*[·•|,]\s*/u', $h->tagline, -1, PREG_SPLIT_NO_EMPTY) as $tag)
                                    <li class="label">{{ $tag }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="ix-body fade">
                        @if ($h->desc)
                            <div class="ix-desc">{!! $h->desc !!}</div>
                        @endif
                        <div class="ix-meta">
                            <span class="ix-go"><span>{{ __('site.visit_imprint') }}</span><x-arrow /></span>
                            @if ($h->books)
                                <span class="label">{{ trans_choice('site.books_count', $h->books, ['count' => $h->books]) }}</span>
                            @endif
                            @if ($h->site)
                                <a class="label ix-site" href="{{ $h->m->website }}" target="_blank" rel="noopener">{{ $h->site }} ↗</a>
                            @endif
                        </div>
                    </div>

                    {{-- cilt: yayınevi renginde kumaş kapak, kâğıt etikette logo; üzerine gelince kapak aralanır --}}
                    <a href="{{ $h->url }}" class="ix-book fade" tabindex="-1" aria-hidden="true">
                        <span class="ix-pages"></span>
                        <span class="ix-cover">
                            @if ($h->cover)
                                <img class="ix-cover-img" src="{{ $h->cover }}" alt="" loading="lazy" decoding="async">
                            @endif
                            <span class="ix-foil"></span>
                            @if ($h->logo)
                                <span class="ix-plate">
                                    <img class="logo-day" src="{{ $h->logo }}" style="height: {{ $h->logoH }}px" alt="" loading="lazy" decoding="async">
                                    @if ($h->logoDark)
                                        <img class="logo-night" src="{{ $h->logoDark }}" style="height: {{ $h->logoH }}px" alt="" loading="lazy" decoding="async">
                                    @endif
                                </span>
                            @else
                                <span class="ix-plate ix-plate-text">{{ $h->m->name }}</span>
                            @endif
                            <span class="ix-cover-foot">{{ $h->spine }}@if ($h->year) · {{ $h->year }}@endif</span>
                        </span>
                    </a>
                </article>
            @empty
                <p class="label" style="padding:60px 0">{{ __('site.empty') }}</p>
            @endforelse
        </div>
    </section>
@endsection
