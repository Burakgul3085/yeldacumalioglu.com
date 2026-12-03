@extends('layouts.site')

@section('content')
    <x-page-hero :title="$event->t('title')" :label="$event->typeLabel()">
        <div class="meta-row fade">
            <div><span class="label">{{ __('site.events') }}</span><b>{{ $event->starts_at->translatedFormat('j F Y, H:i') }}</b></div>
            @if ($event->venue) <div><span class="label">{{ __('site.archive_location') }}</span><b>{{ collect([$event->venue, $event->city])->filter()->join(', ') }}</b></div> @endif
        </div>
    </x-page-hero>

    <section class="section">
        <div class="wrap-narrow">
            @if ($d = $event->t('description')) <div class="prose fade">{!! $d !!}</div> @endif
            @if ($event->url) <a href="{{ $event->url }}" class="btn" target="_blank" rel="noopener">{{ __('site.read_more') }} <x-arrow /></a> @endif
        </div>
        @if ($event->getMedia('gallery')->isNotEmpty())
            <div class="wrap" style="margin-top:80px">
                <div class="archive-grid">
                    @foreach ($event->getMedia('gallery') as $m)
                        <figure class="clip fade"><div class="ph"><img src="{{ $m->hasGeneratedConversion('medium') ? $m->getUrl('medium') : $m->getUrl() }}" alt="{{ $event->t('title') }}" loading="lazy"></div></figure>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
