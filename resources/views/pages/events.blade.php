@extends('layouts.site')

@php
    $years = $past->getCollection()->groupBy(fn ($e) => $e->starts_at->format('Y'));
    $stats = [
        ['n' => $upcoming->count(), 'l' => __('site.evx_stat_upcoming')],
        ['n' => $past->total(), 'l' => __('site.evx_stat_past')],
        ['n' => $cities, 'l' => __('site.evx_stat_cities')],
    ];
    if ($since) {
        $stats[] = ['n' => \Illuminate\Support\Carbon::parse($since)->format('Y'), 'l' => __('site.evx_stat_since')];
    }
@endphp

@section('content')
<div class="evx">
    {{-- ============ Giriş: ajanda başlığı, sayılar ve ayın takvimi ============ --}}
    <section class="evx-hero">
        <span class="evx-ghost" aria-hidden="true">{{ __('site.evx_kicker') }}</span>
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('home') }}">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</a><span class="label">/</span>
                <span class="label label-gold">{{ __('site.events') }}</span>
            </div>

            <div class="evx-hero-grid">
                <div class="evx-intro">
                    <span class="evx-kicker fade"><i aria-hidden="true"></i>{{ __('site.evx_kicker') }}<i aria-hidden="true"></i></span>
                    <h1 class="evx-h1 fade">{{ emphasis(page_text('events', 'title')) }}</h1>
                    <p class="evx-lede fade">{{ page_text('events', 'lede') }}</p>
                    <dl class="evx-stats fade">
                        @foreach ($stats as $s)
                            <div><dt>{{ $s['l'] }}</dt><dd>{{ $s['n'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
                <x-event-calendar :month="$month" :marks="$marks" class="evx-cal" />
            </div>
        </div>
    </section>

    {{-- ============ Yaklaşan: her biri bir davetiye ============ --}}
    <section class="evx-sec evx-up">
        <div class="wrap">
            <header class="evx-head fade">
                <h2>{{ emphasis(__('site.evx_upcoming')) }}</h2>
                <span class="evx-head-line" aria-hidden="true"></span>
                @if ($upcoming->isNotEmpty())<span class="evx-head-n">{{ __('site.evx_count', ['count' => $upcoming->count()]) }}</span>@endif
            </header>

            @if ($upcoming->isNotEmpty())
                <div class="evx-invites">
                    @foreach ($upcoming as $e)
                        <x-event-invite :event="$e" :href="lroute('events.show', $e->slug)" />
                    @endforeach
                </div>
            @else
                <div class="evx-empty fade">
                    <i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i>
                    <span class="evx-empty-ic" aria-hidden="true">
                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1"><rect x="6" y="9" width="36" height="33" rx="1.5"/><path d="M6 18h36M15 4v9M33 4v9"/><path d="M24 25.5l1.9 3.9 4.3.6-3.1 3 .7 4.3-3.8-2-3.8 2 .7-4.3-3.1-3 4.3-.6z"/></svg>
                    </span>
                    <div class="evx-empty-t">
                        <h3>{{ emphasis(__('site.evx_empty_title')) }}</h3>
                        <p>{{ __('site.evx_empty') }}</p>
                    </div>
                    <a class="btn" href="#bulten">{{ __('site.evx_subscribe') }} <x-arrow /></a>
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Gerçekleşenler: yıllara ayrılmış zaman çizelgesi ============ --}}
    <section class="evx-sec evx-past">
        <div class="wrap">
            <header class="evx-head fade">
                <h2>{{ emphasis(__('site.evx_past')) }}</h2>
                <span class="evx-head-line" aria-hidden="true"></span>
                @if ($past->total())<span class="evx-head-n">{{ __('site.evx_count', ['count' => $past->total()]) }}</span>@endif
            </header>

            @forelse ($years as $year => $items)
                <div class="evx-year">
                    <div class="evx-yr fade" aria-hidden="true"><b>{{ $year }}</b><small>{{ __('site.evx_count', ['count' => $items->count()]) }}</small></div>
                    <ol class="evx-list">
                        @foreach ($items as $e)
                            @php
                                $photos = $e->getMedia('gallery')->filter(fn ($m) => str_starts_with((string) $m->mime_type, 'image/'));
                                $cover = $photos->first();
                                $coverUrl = $cover ? ($cover->hasGeneratedConversion('thumb') ? $cover->getUrl('thumb') : $cover->getUrl()) : null;
                                $place = collect([$e->venue, $e->city])->filter()->join(' · ');
                                $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $e->t('description'))));
                            @endphp
                            <li class="fade" style="--k: {{ $loop->index % 4 }}">
                                <a class="evx-item" href="{{ lroute('events.show', $e->slug) }}">
                                    <span class="evx-dot" aria-hidden="true"></span>
                                    <span class="evx-when">
                                        <b>{{ $e->starts_at->format('d') }}</b>
                                        <span>{{ $e->starts_at->translatedFormat('F') }}</span>
                                        <i>{{ $e->starts_at->translatedFormat('l') }}</i>
                                    </span>
                                    <span class="evx-ph @unless ($coverUrl) is-none @endunless" aria-hidden="true">
                                        @if ($coverUrl)
                                            <img src="{{ $coverUrl }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            <span class="evx-ph-mono">{{ setting('general.monogram', 'YC') }}</span>
                                        @endif
                                    </span>
                                    <span class="evx-body">
                                        <span class="evx-type">{{ $e->typeLabel() }}</span>
                                        <h3 class="evx-title">{{ $e->t('title') }}</h3>
                                        @if ($place)
                                            <span class="evx-place">
                                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M8 15s5.5-5.3 5.5-9.2A5.5 5.5 0 0 0 2.5 5.8C2.5 9.7 8 15 8 15Z"/><circle cx="8" cy="6" r="2"/></svg>
                                                {{ $place }}
                                            </span>
                                        @endif
                                        @if ($text !== '')<span class="evx-excerpt">{{ \Illuminate\Support\Str::limit($text, 150) }}</span>@endif
                                    </span>
                                    <span class="evx-aside">
                                        <span class="evx-stamp">{{ __('site.ev_done') }}</span>
                                        @if ($photos->count())<span class="evx-pc">{{ __('site.evx_photos', ['count' => $photos->count()]) }}</span>@endif
                                        <x-arrow class="evx-arrow" />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @empty
                <p class="evx-none fade">{{ __('site.evx_none') }}</p>
            @endforelse

            <x-pager :paginator="$past" />
        </div>
    </section>
</div>
@endsection
