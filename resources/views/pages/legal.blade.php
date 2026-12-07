@extends('layouts.site')

@php
    $other = $type === 'privacy' ? 'cookies' : 'privacy';
    $signature = storage_url(setting('media.signature'));
    $points = __("site.legal_ui.points.{$type}");
@endphp

@section('content')
<div class="lg lg-{{ $type }}">
    {{-- ============ Giriş ============ --}}
    <section class="lg-hero">
        <span class="lg-ghost" aria-hidden="true">§</span>
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('home') }}">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</a><span class="label">/</span>
                <span class="label label-gold">{{ $title }}</span>
            </div>
            <div class="lg-hero-grid">
                <div>
                    <span class="lg-kicker fade"><i aria-hidden="true"></i>{{ __('site.legal_ui.kicker') }}</span>
                    <h1 class="lg-h1 fade">{{ $title }}</h1>
                    <p class="lg-lede fade">{{ __("site.legal_ui.lede.{$type}") }}</p>
                    <ul class="lg-meta fade">
                        <li><small>{{ __('site.legal_ui.effective') }}</small>{{ $effective->translatedFormat('j F Y') }}</li>
                        <li><small>{{ __('site.legal_ui.version') }}</small>1.0</li>
                        <li><small>{{ __('site.legal_ui.toc') }}</small>{{ count($toc) }} {{ mb_strtolower(__('site.legal_ui.article')) }}</li>
                        <li><small>{{ __('site.legal_ui.reading') }}</small>{{ __('site.legal_ui.read', ['n' => $minutes]) }}</li>
                    </ul>
                </div>
                @if (is_array($points))
                    <aside class="lg-brief fade" aria-label="{{ __('site.legal_ui.brief') }}">
                        <span class="lg-seal" aria-hidden="true">§</span>
                        <b>{{ __('site.legal_ui.brief') }}</b>
                        <ul>
                            @foreach ($points as $p)
                                <li>{{ $p }}</li>
                            @endforeach
                        </ul>
                    </aside>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Metin ============ --}}
    <section class="lg-body">
        <div class="wrap lg-grid">
            <nav class="lg-toc" aria-label="{{ __('site.legal_ui.toc') }}">
                <span class="lg-toc-h">{{ __('site.legal_ui.toc') }}</span>
                <ol>
                    @foreach ($toc as $t)
                        <li><a href="#{{ $t['id'] }}" data-toc="{{ $t['id'] }}"><i>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</i>{{ $t['title'] }}</a></li>
                    @endforeach
                </ol>
                <div class="lg-toc-acts">
                    <button type="button" class="lg-link" data-print>
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M4 6V1.5h8V6M4 12H2.5V6h11v6H12M4 9.5h8v5H4z"/></svg>
                        {{ __('site.legal_ui.print') }}
                    </button>
                    <a class="lg-link" href="{{ lroute($other) }}">
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M4 1.5h5.5L13 5v9.5H4z"/><path d="M9.5 1.5V5H13"/></svg>
                        {{ __("site.legal_ui.other.{$type}") }} <span aria-hidden="true">→</span>
                    </a>
                </div>
            </nav>

            <article class="lg-doc">
                <i class="lg-corner" aria-hidden="true"></i><i class="lg-corner" aria-hidden="true"></i><i class="lg-corner" aria-hidden="true"></i><i class="lg-corner" aria-hidden="true"></i>
                <div class="lg-prose">{!! $body !!}</div>

                <footer class="lg-sign">
                    <span class="lg-sign-date">{{ $effective->translatedFormat('j F Y') }}</span>
                    <div class="lg-sign-who">
                        @if ($signature)
                            <img src="{{ $signature }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <b>{{ $controller }}</b>
                        <small>{{ __('site.legal_ui.sign_role') }}</small>
                    </div>
                </footer>
            </article>
        </div>

        <div class="wrap">
            <div class="lg-ask fade">
                <span class="lg-ask-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3.5 6 8.5 7 8.5-7"/></svg></span>
                <div>
                    <b>{{ __('site.legal_ui.questions') }}</b>
                    <p>{{ __('site.legal_ui.questions_text') }}</p>
                </div>
                <a class="btn" href="{{ lroute('contact') }}">{{ __('site.legal_ui.contact') }} <x-arrow /></a>
            </div>
        </div>
    </section>
</div>
@endsection
