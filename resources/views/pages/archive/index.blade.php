@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $mono = setting('general.monogram', 'YC');
@endphp

@section('content')
<div class="arp">

    {{-- ============ Giriş: başlık ve albüme yapıştırılmış bir fotoğraf ============ --}}
    <section class="ar-hero">
        <span class="ar-side" aria-hidden="true">{{ __('site.archive_page.side') }}@if ($span) <i>✦</i> {{ $span }}@endif</span>
        <div class="wrap ar-hero-grid">
            <div class="ar-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.archive') }}</span></div>
                <h1 class="ar-reveal fade"><span class="ar-curtain">{{ emphasis(page_text('archive', 'title')) }}</span></h1>
                <p class="ar-lede fade">{{ page_text('archive', 'lede') }}</p>
                @if ($albums->isNotEmpty())
                    <dl class="ar-stats fade">
                        <div><dt class="label">{{ __('site.archive_page.albums') }}</dt><dd data-count="{{ $albums->count() }}">{{ $albums->count() }}</dd></div>
                        <div><dt class="label">{{ __('site.archive_page.records') }}</dt><dd data-count="{{ $total }}">{{ $total }}</dd></div>
                        @if ($span)<div><dt class="label">{{ __('site.archive_page.years') }}</dt><dd>{{ $span }}</dd></div>@endif
                    </dl>
                    <a class="ar-down fade" href="#albumler"><i aria-hidden="true"></i>{{ __('site.archive_page.to_albums') }} <span aria-hidden="true">↓</span></a>
                @endif
            </div>

            <div class="ar-hero-photo">
                <span class="ar-rings fade" aria-hidden="true"><svg viewBox="0 0 200 200"><circle cx="100" cy="100" r="99"/><circle cx="100" cy="100" r="88"/><circle class="dot" cx="100" cy="100" r="70"/></svg></span>
                <span class="ar-ghost" aria-hidden="true">{{ $mono }}</span>
                @if (count($stack))
                    <a class="ar-stack fade" href="{{ $heroUrl ?? '#' }}" data-n="{{ count($stack) }}" @if (! $heroUrl) tabindex="-1" aria-hidden="true" @endif>
                        @foreach (array_reverse($stack, true) as $k => $p)
                            <span class="ar-print" data-k="{{ $k }}" style="--r: {{ $p['ratio'] }}; --k: {{ $k }}">
                                <img src="{{ $p['src'] }}" alt="{{ $k === 0 ? $p['caption'] : '' }}" decoding="async" @if ($k === 0) fetchpriority="high" @else loading="lazy" @endif>
                                @if ($k === 0 && $p['caption'])<span class="ar-print-cap">{{ $p['caption'] }}</span>@endif
                                @if ($k === 0)
                                    <span class="ar-stamp" aria-hidden="true">
                                        <svg viewBox="0 0 100 100"><defs><path id="ar-stamp-c" d="M50 50 m-37 0 a37 37 0 1 1 74 0 a37 37 0 1 1 -74 0"/></defs>
                                            <text font-family="Inter Variable, Inter, sans-serif" font-size="7.4" font-weight="500" fill="currentColor"><textPath href="#ar-stamp-c" textLength="230" lengthAdjust="spacing">{{ mb_strtoupper(__('site.archive_page.stamp'), 'UTF-8') }}&#160;</textPath></text></svg>
                                        <b>{{ $mono }}</b>
                                    </span>
                                @endif
                            </span>
                        @endforeach
                    </a>
                @else
                    <span class="ar-stack fade" data-n="1" aria-hidden="true">
                        <span class="ar-print ar-print-mono" data-k="0" style="--r: .8; --k: 0">
                            <span class="ar-print-img"><b>{{ $mono }}</b></span>
                            <span class="ar-print-cap">{{ $siteName }}</span>
                        </span>
                    </span>
                @endif
            </div>
        </div>
    </section>

    @if ($albums->isEmpty())
        {{-- ============ Henüz yayımlanmış albüm yok ============ --}}
        <section class="ar-soon">
            <div class="wrap-narrow fade">
                <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <h2>{{ emphasis(__('site.archive_page.soon_title')) }}</h2>
                <p>{{ __('site.archive_page.soon_text') }}</p>
                <div class="ar-soon-links">
                    <a class="btn-solid" href="{{ lroute('about') }}">{{ __('site.about') }} <x-arrow /></a>
                    <a class="btn" href="{{ lroute('writings.index') }}">{{ __('site.writings') }} <x-arrow /></a>
                </div>
            </div>
        </section>
    @else
        {{-- ============ İçindekiler: albümler ============ --}}
        <section class="ar-toc" id="albumler">
            <div class="wrap">
                <header class="ar-head ar-head-center fade">
                    <span class="label label-gold">{{ __('site.archive_page.contents') }}</span>
                    <h2>{{ __('site.archive_page.contents_title') }}</h2>
                    <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                </header>

                <ol class="ar-shelf" data-count="{{ $albums->count() }}">
                    @foreach ($albums as $a)
                        @php
                            $desc = trim(strip_tags((string) $a->t('description')));
                            $aspan = \App\Models\ArchiveCollection::spanOf([$a->first_date, $a->last_date]);
                        @endphp
                        <li class="ar-vol fade" style="--k: {{ $loop->index % 4 }}">
                            <a href="{{ $a->url() }}" class="ar-vol-link">
                                <x-album-book :album="$a" :n="$loop->iteration" />
                                <span class="ar-vol-text">
                                    <span class="label label-gold">{{ __('site.archive_page.count', ['count' => $a->items_count]) }}@if ($aspan) · {{ $aspan }}@endif</span>
                                    <b class="ar-vol-title">{{ $a->t('title') }}</b>
                                    @if ($desc !== '')<span class="ar-vol-desc">{{ $desc }}</span>@endif
                                    <span class="ar-vol-go">{{ __('site.archive_page.open') }} <x-arrow /></span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif
</div>
@endsection
