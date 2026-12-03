@extends('layouts.site')

@section('content')
    <section class="page-hero" style="border-bottom:0;position:relative">
        <div style="position:absolute;inset:0 auto 0 0;width:clamp(10px,1.4vw,18px);background:{{ $imprint->color }}" aria-hidden="true"></div>
        <div class="wrap">
            <div class="crumb fade"><a class="label" href="{{ lroute('imprints.index') }}">{{ __('site.imprints') }}</a><span class="label">/</span><span class="label label-gold">{{ $imprint->t('tagline') }}</span></div>
            <h1 class="fade">{{ $imprint->name }}</h1>
            <div class="meta-row fade">
                @if ($imprint->founded_year) <div><span class="label">{{ __('site.founded') }}</span><b>{{ $imprint->founded_year }}</b></div> @endif
                @if ($imprint->editor) <div><span class="label">{{ __('site.editor') }}</span><b>{{ $imprint->editor }}</b></div> @endif
                @if ($imprint->website) <div><span class="label">{{ __('site.visit_website') }}</span><b><a class="ulink" style="position:relative" href="{{ $imprint->website }}" target="_blank" rel="noopener">{{ parse_url($imprint->website, PHP_URL_HOST) }}</a></b></div> @endif
            </div>
        </div>
    </section>

    @if ($cover = $imprint->imageUrl('cover', 'large'))
        <div class="wrap fade"><img src="{{ $cover }}" alt="{{ $imprint->name }}" style="width:100%;max-height:70vh;object-fit:cover"></div>
    @endif

    @if ($imprint->t('story') || $imprint->t('description'))
        <section class="section">
            <div class="wrap-narrow">
                <div class="prose dropcap fade">{!! $imprint->t('story') ?: $imprint->t('description') !!}</div>
            </div>
        </section>
    @endif

    @if ($books->isNotEmpty())
        <section class="section tight">
            <div class="wrap">
                <x-sec-head :heading="__('site.books')" />
                <div class="book-grid">
                    @foreach ($books as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
                <x-pager :paginator="$books" />
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <div class="ribbon" style="margin-top:60px">
            <div class="track">
                @foreach ($others as $o)
                    <a href="{{ lroute('imprints.show', $o->slug) }}"><span>{{ $o->name }}</span></a><em>✦</em>
                @endforeach
            </div>
        </div>
    @endif
@endsection
