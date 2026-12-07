@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $mono = setting('general.monogram', 'YC');
@endphp

@section('content')
<div class="arp">

    {{-- ============ Giriş: başlık ve albüme yapıştırılmış bir fotoğraf ============ --}}
    <section class="ar-hero">
        <div class="wrap ar-hero-grid">
            <div class="ar-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.archive') }}</span></div>
                <h1 class="fade">{{ emphasis(__('site.archive_page.title')) }}</h1>
                <p class="ar-lede fade">{{ __('site.archive_page.lede') }}</p>
                @if ($albums->isNotEmpty())
                    <dl class="ar-stats fade">
                        <div><dt class="label">{{ __('site.archive_page.albums') }}</dt><dd>{{ $albums->count() }}</dd></div>
                        <div><dt class="label">{{ __('site.archive_page.records') }}</dt><dd>{{ $total }}</dd></div>
                        @if ($span)<div><dt class="label">{{ __('site.archive_page.years') }}</dt><dd>{{ $span }}</dd></div>@endif
                    </dl>
                @endif
            </div>

            <div class="ar-hero-photo fade">
                @if ($hero && $hero['src'])
                    <a class="ar-print" href="{{ $heroUrl ?? '#' }}" style="--r: {{ $hero['ratio'] }}" @if (! $heroUrl) tabindex="-1" aria-hidden="true" @endif>
                        <span class="ar-print-img"><img src="{{ $hero['src'] }}" alt="{{ $hero['caption'] }}" decoding="async" fetchpriority="high"></span>
                        <i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i>
                        @if ($hero['caption'])<span class="ar-print-cap">{{ $hero['caption'] }}</span>@endif
                    </a>
                @else
                    <span class="ar-print ar-print-mono" aria-hidden="true">
                        <span class="ar-print-img"><b>{{ $mono }}</b></span>
                        <i class="ar-corner"></i><i class="ar-corner"></i><i class="ar-corner"></i><i class="ar-corner"></i>
                        <span class="ar-print-cap">{{ $siteName }}</span>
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
        <section class="ar-toc">
            <div class="wrap">
                <header class="ar-head fade">
                    <span class="label label-gold">{{ __('site.archive_page.contents') }}</span>
                    <h2>{{ __('site.archive_page.contents_title') }}</h2>
                </header>

                <ol class="ar-chapters">
                    @foreach ($albums as $a)
                        @php
                            $cover = $a->coverUrl('large');
                            $desc = trim(strip_tags((string) $a->t('description')));
                            $aspan = \App\Models\ArchiveCollection::spanOf([$a->first_date, $a->last_date]);
                            $thumbs = $a->preview->filter(fn ($i) => $i->previewUrl('thumb') && $i->id !== $a->cover_item_id)->take(4);
                        @endphp
                        <li class="ar-chapter fade">
                            <a href="{{ $a->url() }}" class="ar-chapter-link">
                                <span class="ar-chapter-cover">
                                    <span class="ar-print-img">
                                        @if ($cover)<img src="{{ $cover }}" alt="" loading="lazy" decoding="async">@else<b>{{ $mono }}</b>@endif
                                    </span>
                                    <i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i>
                                </span>
                                <span class="ar-chapter-text">
                                    <span class="ar-chapter-no" aria-hidden="true">{{ roman($loop->iteration) }}.</span>
                                    <span class="label label-gold">{{ __('site.archive_page.count', ['count' => $a->items_count]) }}@if ($aspan) · {{ $aspan }}@endif</span>
                                    <b class="ar-chapter-title">{{ $a->t('title') }}</b>
                                    @if ($desc !== '')<span class="ar-chapter-desc">{{ $desc }}</span>@endif
                                    @if ($thumbs->isNotEmpty())
                                        <span class="ar-chapter-thumbs" aria-hidden="true">
                                            @foreach ($thumbs as $t)<img src="{{ $t->previewUrl('thumb') }}" alt="" loading="lazy" decoding="async">@endforeach
                                        </span>
                                    @endif
                                    <span class="ar-chapter-go">{{ __('site.archive_page.open') }} <x-arrow /></span>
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
