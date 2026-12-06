@extends('layouts.site')

@php
    $mono = setting('general.monogram', 'YC');
    $desc = trim((string) $collection->t('description'));
@endphp

@section('content')
<div class="arp">
    {{-- ============ Albüm kapağı ============ --}}
    <section class="ar-hero ar-hero-album">
        <div class="wrap ar-hero-grid">
            <div class="ar-intro">
                <div class="crumb fade">
                    <a class="label" href="{{ lroute('archive.index') }}">{{ __('site.archive') }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.archive_page.albums_label') }}</span>
                </div>
                <h1 class="ar-h1-album fade">{{ $collection->t('title') }}</h1>
                @if ($desc !== '')
                    <div class="ar-lede ar-prose fade">{!! $desc !!}</div>
                @endif
                <dl class="ar-stats fade">
                    <div><dt class="label">{{ __('site.archive_page.records') }}</dt><dd>{{ $items->total() }}</dd></div>
                    @if ($span)<div><dt class="label">{{ __('site.archive_page.years') }}</dt><dd>{{ $span }}</dd></div>@endif
                </dl>
                @if ($collection->visibility !== 'public')
                    <p class="ar-note fade">{{ $collection->visibility === 'private' ? __('site.archive_private') : __('site.archive_unlisted') }}</p>
                @endif
            </div>

            <div class="ar-album-big fade" aria-hidden="true">
                <span class="ar-album-book">
                    <span class="ar-album-spine"></span>
                    <span class="ar-album-window">
                        @if ($cover)<img src="{{ $cover }}" alt="" decoding="async">@else<span>{{ $mono }}</span>@endif
                    </span>
                    <span class="ar-album-foil">{{ $collection->t('title') }}</span>
                </span>
            </div>
        </div>
    </section>

    <section class="ar-list">
        <div class="wrap">
            @if ($items->isEmpty())
                <div class="ar-none fade">
                    <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                    <p>{{ __('site.archive_page.none') }}</p>
                </div>
            @else
                @include('pages.archive._grid', ['items' => $items, 'token' => $token])
                <x-pager :paginator="$items" />
            @endif
            <div class="ar-back fade">
                <a class="btn" href="{{ lroute('archive.index') }}">{{ __('site.archive_page.back') }} <x-arrow /></a>
            </div>
        </div>
    </section>
</div>
@endsection
