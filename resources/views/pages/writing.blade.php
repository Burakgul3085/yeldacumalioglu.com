@extends('layouts.site')

@section('content')
    <article>
        <header class="article-head">
            <div class="wrap">
                <span class="label label-gold fade">{{ collect([$post->category, $post->published_at?->translatedFormat('j F Y'), __('site.min_read', ['count' => $post->readingMinutes()])])->filter()->join(' · ') }}</span>
                <h1 class="fade">{{ $post->t('title') }}</h1>
                @if ($post->t('excerpt')) <p class="lede fade">{{ $post->t('excerpt') }}</p> @endif
            </div>
        </header>

        @if ($cover = $post->imageUrl('cover', 'large'))
            <figure class="article-cover fade"><img src="{{ $cover }}" alt="{{ $post->t('title') }}" style="width:100%"></figure>
        @endif

        <div class="wrap-narrow">
            <div class="prose dropcap fade">{{ safe_html($post->t('body')) }}</div>

            <div class="ornament" aria-hidden="true">✦ ✦ ✦</div>

            @if ($sig = storage_url(setting('media.signature')))
                <div class="signature"><img src="{{ $sig }}" alt="{{ setting('general.site_name') }}"></div>
            @endif

            @if ($post->source_name)
                <p class="label" style="margin-top:40px">{{ __('site.first_published') }}:
                    @if ($post->source_url) <a href="{{ $post->source_url }}" target="_blank" rel="noopener" style="color:var(--ink)">{{ $post->source_name }}</a> @else {{ $post->source_name }} @endif
                </p>
            @endif

            <nav style="display:flex;justify-content:space-between;gap:30px;margin-top:80px;border-top:1px solid var(--ink);padding-top:30px">
                <div>@if ($prev) <span class="label">← {{ __('site.prev') }}</span><a href="{{ lroute('writings.show', $prev->slug) }}" class="serif" style="display:block;font-size:24px;margin-top:6px">{{ $prev->t('title') }}</a> @endif</div>
                <div style="text-align:right">@if ($next) <span class="label">{{ __('site.next') }} →</span><a href="{{ lroute('writings.show', $next->slug) }}" class="serif" style="display:block;font-size:24px;margin-top:6px">{{ $next->t('title') }}</a> @endif</div>
            </nav>
        </div>
    </article>
@endsection
