@extends('layouts.site')

@php
    $icons = [
        'pages' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'story' => '<path d="M4 5.5C6.5 4 9.5 4 12 5.5 14.5 4 17.5 4 20 5.5V19c-2.5-1.5-5.5-1.5-8 0-2.5-1.5-5.5-1.5-8 0z"/><path d="M12 5.5V19"/>',
        'books' => '<path d="M5 4h4v16H5zM10 4h4v16h-4z"/><path d="M15.5 4.6l3.8-1 3.7 15.5-3.8 1z"/>',
        'imprints' => '<path d="M4 20h16M6 20V9l6-5 6 5v11"/><path d="M10 20v-6h4v6"/>',
        'posts' => '<path d="M4 20l1.5-5L16 4.5l3.5 3.5L9 18.5z"/><path d="M14 6.5l3.5 3.5"/>',
        'archive' => '<rect x="3.5" y="5" width="17" height="14" rx="1"/><circle cx="9" cy="10" r="1.8"/><path d="M20.5 16l-5-5-8 8"/>',
        'albums' => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 3v18"/>',
        'events' => '<rect x="3.5" y="5" width="17" height="15" rx="1"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'press' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2M7.5 9h6M7.5 12.5h6M7.5 16h4"/>',
        'people' => '<circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c.8-3.6 3.6-5.5 7-5.5s6.2 1.9 7 5.5"/>',
    ];
    $groups = $result['groups'] ?? [];
@endphp

@section('content')
    {{-- ============ Arama kutusu ============ --}}
    <section class="srp-hero">
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('home') }}">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</a><span class="label">/</span>
                <span class="label label-gold">{{ __('site.search') }}</span>
            </div>
            <span class="sl-kicker fade"><i aria-hidden="true"></i>{{ __('site.search_ui.kicker') }}</span>
            <form method="get" action="{{ lroute('search') }}" role="search" class="sl-form fade">
                <svg class="sl-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>
                <label for="sq" class="visually-hidden">{{ __('site.search') }}</label>
                <input id="sq" type="search" name="q" value="{{ $q }}" placeholder="{{ __('site.search_ui.placeholder') }}" autocomplete="off" @if ($q === '') autofocus @endif>
                <span></span>
                <button type="submit" class="sl-go" aria-label="{{ __('site.search_ui.go') }}">
                    <svg viewBox="0 0 26 10" fill="none" stroke="currentColor" aria-hidden="true"><path d="M0 5h25M21 1l4 4-4 4"/></svg>
                </button>
                <span class="sl-line" aria-hidden="true"></span>
            </form>

            @if ($q !== '')
                <div class="srp-meta fade">
                    @if (mb_strlen($q) < 2)
                        <p>{{ __('site.search_min') }}</p>
                    @elseif ($groups)
                        <p><b>{{ __('site.search_ui.count', ['count' => $result['total']]) }}</b> · {{ __('site.search_results', ['q' => $q]) }}</p>
                        <ul class="srp-jump" aria-label="{{ __('site.search_ui.jump') }}">
                            @foreach ($groups as $key => $g)
                                <li><a href="#sonuc-{{ $key }}">{{ $g['label'] }} <i>{{ $g['count'] }}</i></a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Sonuçlar ============ --}}
    <section class="srp-body">
        <div class="wrap">
            @if ($groups)
                @foreach ($groups as $key => $g)
                    <div class="srp-group" id="sonuc-{{ $key }}">
                        <header class="srp-gh fade">
                            <h2>{{ $g['label'] }}</h2>
                            <span>{{ __('site.search_ui.count', ['count' => $g['count']]) }}</span>
                        </header>
                        <ol class="srp-list">
                            @foreach ($g['items'] as $it)
                                @php $external = str_starts_with($it['url'], 'http') && ! str_starts_with($it['url'], url('/')); @endphp
                                <li class="fade">
                                    <a class="srp-item" href="{{ $it['url'] }}" @if ($external) target="_blank" rel="noopener" @endif>
                                        <span @class(['sl-th', 'is-ico' => ! $it['img']])>
                                            @if ($it['img'])
                                                <img src="{{ $it['img'] }}" alt="" loading="lazy" decoding="async">
                                            @else
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1" aria-hidden="true">{!! $icons[$key] ?? $icons['pages'] !!}</svg>
                                            @endif
                                        </span>
                                        <span class="sl-tx">
                                            <b>{!! \App\Support\SiteSearch::highlight($it['title'], $q) !!}</b>
                                            @if ($it['sub'])<small>{!! \App\Support\SiteSearch::highlight($it['sub'], $q) !!}</small>@endif
                                            @if ($it['snippet'])<small class="sl-snip">{!! \App\Support\SiteSearch::highlight($it['snippet'], $q) !!}</small>@endif
                                        </span>
                                        <span class="sl-arr" aria-hidden="true">{{ $external ? '↗' : '→' }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            @else
                <div class="srp-empty fade">
                    @if (mb_strlen($q) >= 2)
                        <h2>{{ __('site.search_ui.none', ['q' => $q]) }}</h2>
                        <p>{{ __('site.search_ui.none_hint') }}</p>
                    @endif
                    <div class="sl-sub"><span>{{ __('site.search_ui.pages') }}</span></div>
                    <ul class="sl-pages">
                        @foreach ($pages as $p)
                            <li>
                                <a href="{{ $p['url'] }}" class="sl-page">
                                    <i>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</i>
                                    <b>{{ $p['title'] }}</b>
                                    <small>{{ $p['sub'] }}</small>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>
@endsection
