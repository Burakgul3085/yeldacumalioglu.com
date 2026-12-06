@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $mono = setting('general.monogram', 'YC');
    $span = $years->isEmpty() ? null : collect([$years->min(), $years->max()])->unique()->join('–');
    $typeLabel = fn ($k) => app()->getLocale() === 'en' ? (\App\Models\ArchiveItem::TYPES_EN[$k] ?? $k) : (\App\Models\ArchiveItem::TYPES[$k] ?? $k);
    // süzgeç adresi: verilen değerleri koruyarak tek parametreyi değiştirir
    $link = fn (array $over) => lroute('archive.index', array_filter(array_merge(['tur' => $type, 'yil' => $year, 'q' => $q ?: null], $over), fn ($v) => filled($v))).'#kayitlar';
@endphp

@section('content')
<div class="arp">

    {{-- ============ Giriş: solda başlık ve arama, sağda arşiv masası ============ --}}
    <section class="ar-hero">
        <div class="wrap ar-hero-grid">
            <div class="ar-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.archive') }}</span></div>
                <h1 class="fade">{{ emphasis(__('site.archive_page.title')) }}</h1>
                <p class="ar-lede fade">{{ __('site.archive_page.lede') }}</p>

                @if ($total)
                    <dl class="ar-stats fade">
                        <div><dt class="label">{{ __('site.archive_page.records') }}</dt><dd>{{ $total }}</dd></div>
                        @if ($collections->isNotEmpty())<div><dt class="label">{{ __('site.archive_page.albums') }}</dt><dd>{{ $collections->count() }}</dd></div>@endif
                        @if ($span)<div><dt class="label">{{ __('site.archive_page.years') }}</dt><dd>{{ $span }}</dd></div>@endif
                    </dl>

                    <form class="ar-search fade" method="get" action="{{ lroute('archive.index') }}#kayitlar" role="search">
                        <label class="visually-hidden" for="aq">{{ __('site.archive_search') }}</label>
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="8.5" cy="8.5" r="6"/><path d="m13 13 5 5"/></svg>
                        <input id="aq" type="search" name="q" value="{{ $q }}" placeholder="{{ __('site.archive_page.search') }}" autocomplete="off">
                        @if ($type)<input type="hidden" name="tur" value="{{ $type }}">@endif
                        <button type="submit">{{ __('site.archive_page.search_btn') }}</button>
                    </form>
                @endif
            </div>

            {{-- masa: baskı, zarf ve arşiv etiketi --}}
            <div class="ar-desk fade" aria-hidden="true">
                <span class="ar-d-photo">
                    <span class="ar-d-photo-in">
                        @if ($photo)
                            <img src="{{ $photo->previewUrl('medium') }}" alt="" decoding="async">
                        @else
                            <span class="ar-d-mono">{{ $mono }}</span>
                        @endif
                    </span>
                    <span class="ar-d-photo-cap">{{ $photo ? ($photo->dateLabel() ?: $photo->typeLabel()) : $siteName }}</span>
                </span>
                <span class="ar-d-letter">
                    <span class="ar-d-stamp"><i>{{ $years->min() ?? now()->year }}</i></span>
                    <span class="ar-d-post">{{ mb_strtoupper(__('site.archive_page.city'), 'UTF-8') }}</span>
                    <span class="ar-d-to"><i>{{ __('site.archive_page.to') }}</i>{{ $siteName }}</span>
                    <span class="ar-d-seal">{{ $mono }}</span>
                </span>
                <span class="ar-d-tag">
                    <span class="ar-d-hole"></span>
                    <b>{{ __('site.archive') }}</b>
                    <span>No. {{ str_pad((string) ($firstNo ?? 1), 3, '0', STR_PAD_LEFT) }}@if ($lastNo && $lastNo != $firstNo) – {{ str_pad((string) $lastNo, 3, '0', STR_PAD_LEFT) }}@endif</span>
                    @if ($span)<i>{{ $span }}</i>@endif
                </span>
            </div>
        </div>
    </section>

    @if (! $total)
        {{-- ============ Boş arşiv: hazırlanıyor ============ --}}
        <section class="ar-soon">
            <div class="wrap-narrow fade">
                <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <h2>{{ emphasis(__('site.archive_page.soon_title')) }}</h2>
                <p>{{ __('site.archive_page.soon_text') }}</p>
                <div class="ar-soon-links">
                    <a class="btn-solid" href="{{ lroute('about') }}">{{ __('site.about') }} <x-arrow /></a>
                    <a class="btn" href="{{ lroute('press.index') }}">{{ __('site.press') }} <x-arrow /></a>
                </div>
            </div>
        </section>
    @else

        {{-- ============ Albümler (koleksiyonlar) ============ --}}
        @if ($collections->isNotEmpty() && ! $filtered && $items->onFirstPage())
            <section class="ar-albums">
                <div class="wrap">
                    <header class="ar-head fade">
                        <span class="label label-gold">{{ __('site.archive_page.albums_label') }}</span>
                        <h2>{{ emphasis(__('site.archive_page.albums_title')) }}</h2>
                    </header>
                    <div @class(['ar-album-row', 'is-few' => $collections->count() < 3])>
                        @foreach ($collections as $c)
                            @php
                                $cover = $c->imageUrl('cover', 'medium');
                                $cspan = $c->first_date ? collect([\Illuminate\Support\Carbon::parse($c->first_date)->year, \Illuminate\Support\Carbon::parse($c->last_date)->year])->unique()->join('–') : null;
                            @endphp
                            <a class="ar-album fade" href="{{ lroute('archive.collection', $c->slug) }}" style="--k: {{ $loop->index }}">
                                <span class="ar-album-book">
                                    <span class="ar-album-spine"></span>
                                    <span class="ar-album-window">
                                        @if ($cover)<img src="{{ $cover }}" alt="" loading="lazy" decoding="async">@else<span>{{ $mono }}</span>@endif
                                    </span>
                                    <span class="ar-album-foil">{{ $c->t('title') }}</span>
                                </span>
                                <span class="ar-album-meta">
                                    <span class="label label-gold">{{ __('site.archive_items', ['count' => $c->items_count]) }}@if ($cspan) · {{ $cspan }}@endif</span>
                                    <b>{{ $c->t('title') }}</b>
                                    @if (filled($d = trim(strip_tags((string) $c->t('description')))))<i>{{ \Illuminate\Support\Str::limit($d, 120) }}</i>@endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ Kartoteks ve kayıtlar ============ --}}
        <section class="ar-list" id="kayitlar">
            <div class="wrap">
                <header class="ar-head ar-head-split fade">
                    <div>
                        <span class="label label-gold">{{ __('site.archive_page.cabinet_label') }}</span>
                        <h2>{{ emphasis(__('site.archive_page.cabinet_title')) }}</h2>
                    </div>
                    @if ($filtered)
                        <a class="ar-clear" href="{{ lroute('archive.index') }}#kayitlar">{{ __('site.archive_page.clear') }} <span aria-hidden="true">×</span></a>
                    @endif
                </header>

                @if ($counts->count() > 1)
                    <nav class="ar-cabinet fade" aria-label="{{ __('site.archive_type') }}" style="--n: {{ $counts->count() + 1 }}">
                        <a @class(['ar-drawer', 'is-on' => ! $type]) href="{{ $link(['tur' => null]) }}" @if (! $type) aria-current="true" @endif>
                            <span class="ar-drawer-plate"><b>{{ __('site.archive_page.all') }}</b></span>
                            <span class="ar-drawer-n">{{ $total }}</span>
                            <i class="ar-drawer-pull" aria-hidden="true"></i>
                        </a>
                        @foreach ($counts as $k => $n)
                            <a @class(['ar-drawer', 'is-on' => $type === $k]) href="{{ $link(['tur' => $k]) }}" @if ($type === $k) aria-current="true" @endif>
                                <span class="ar-drawer-plate"><x-archive-icon :type="$k" /><b>{{ $typeLabel($k) }}</b></span>
                                <span class="ar-drawer-n">{{ $n }}</span>
                                <i class="ar-drawer-pull" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </nav>
                @endif

                @if ($years->count() > 1)
                    <nav class="ar-years fade" aria-label="{{ __('site.archive_year') }}">
                        <a @class(['is-on' => ! $year]) href="{{ $link(['yil' => null]) }}">{{ __('site.archive_page.all_years') }}</a>
                        @foreach ($years as $y)
                            <a @class(['is-on' => $year === $y]) href="{{ $link(['yil' => $y]) }}">{{ $y }}</a>
                        @endforeach
                    </nav>
                @endif

                @if ($q !== '' && $items->total())
                    <p class="ar-query fade">{!! __('site.archive_page.results', ['q' => '<em>'.e($q).'</em>', 'count' => $items->total()]) !!}</p>
                @endif

                @if ($items->isEmpty())
                    <div class="ar-none fade">
                        <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                        <p>{{ __('site.archive_page.none') }}</p>
                        <a class="btn" href="{{ lroute('archive.index') }}#kayitlar">{{ __('site.archive_page.clear') }} <x-arrow /></a>
                    </div>
                @else
                    @include('pages.archive._grid', ['items' => $items])
                    <x-pager :paginator="$items" />
                @endif
            </div>
        </section>
    @endif
</div>
@endsection
