@extends('layouts.site')

@section('content')
    @php
        $portrait = storage_url(setting('media.portrait_alt')) ?: storage_url(setting('media.portrait'));
        $signature = storage_url(setting('media.signature'));
    @endphp

    <x-page-hero :title="__('site.about')" :label="__('site.about')" :lede="tr(setting('general.tagline'))" />

    <section class="section">
        <div class="wrap">
            @foreach ($entries as $e)
                <article class="fade" style="display:grid;grid-template-columns:200px 1fr {{ $e->hasMedia('image') ? '1fr' : '' }};gap:clamp(24px,5vw,70px);padding:clamp(50px,7vw,90px) 0;border-top:1px solid var(--rule)" id="bolum-{{ $loop->iteration }}">
                    <div>
                        <span class="serif" style="font-style:italic;color:var(--gold);font-size:22px">{{ roman($loop->iteration, true) }}.</span>
                        <div class="serif" style="font-size:clamp(46px,5vw,72px);font-weight:300;line-height:1;margin-top:14px">{{ $e->t('period') }}</div>
                    </div>
                    <div>
                        <h2 class="serif" style="font-weight:400;font-size:clamp(30px,3vw,44px);line-height:1.1;margin-bottom:22px">{{ $e->t('title') }}</h2>
                        <div class="prose" style="font-size:21px">{!! $e->t('detail') ?: '<p>'.e($e->t('body')).'</p>' !!}</div>
                    </div>
                    @if ($img = $e->imageUrl('image', 'large'))
                        <figure><img src="{{ $img }}" alt="{{ $e->t('title') }}" loading="lazy" style="box-shadow:var(--shadow)"></figure>
                    @endif
                </article>
            @endforeach
            @if ($entries->isEmpty())
                <p class="label">{{ __('site.empty') }}</p>
            @endif
        </div>
    </section>

    @if ($quotes->isNotEmpty())
        @include('blocks.quotes', ['data' => ['interval' => 7], 'number' => null, 'anchor' => null])
    @endif

    @if ($portrait || $signature)
        <section class="section">
            <div class="wrap-narrow" style="text-align:center">
                @if ($portrait)
                    <img src="{{ $portrait }}" alt="{{ setting('general.site_name') }}" class="fade" style="margin:0 auto;max-width:420px;box-shadow:var(--shadow)">
                @endif
                @if ($signature)
                    <div class="signature fade"><img src="{{ $signature }}" alt="" style="margin:40px auto 0"></div>
                @endif
            </div>
        </section>
    @endif
@endsection
