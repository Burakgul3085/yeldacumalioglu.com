@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.presskit')" :label="__('site.presskit')" />

    <section class="section">
        <div class="wrap item-layout" style="grid-template-columns:1.2fr .8fr">
            <div>
                <span class="label label-gold">{{ __('site.presskit_bio') }}</span>
                <div class="prose fade" style="margin-top:20px">
                    @foreach ($entries as $e)
                        <p><strong>{{ $e->t('period') }}.</strong> {{ $e->t('title') }} — {{ $e->t('body') }}</p>
                    @endforeach
                </div>
            </div>
            <div>
                @if ($portrait = storage_url(setting('media.portrait')))
                    <span class="label label-gold">{{ __('site.presskit_photos') }}</span>
                    <figure class="clip fade" style="margin:20px 0 50px"><div class="ph" style="aspect-ratio:4/5"><img src="{{ $portrait }}" alt="{{ setting('general.site_name') }}"></div>
                        <a class="btn" style="margin-top:16px" href="{{ $portrait }}" download>{{ __('site.download') }} <x-arrow /></a></figure>
                @endif
                @if (! empty($files))
                    <span class="label label-gold">{{ __('site.presskit_files') }}</span>
                    <div class="essay-list" style="margin-top:20px">
                        @foreach ($files as $f)
                            <a href="{{ storage_url($f['file'] ?? null) }}" download>
                                <span class="label">{{ strtoupper(pathinfo($f['file'] ?? '', PATHINFO_EXTENSION)) }}</span>
                                <h3>{{ tr($f['title'] ?? null) }}</h3>
                            </a>
                        @endforeach
                    </div>
                @endif
                @if ($email = setting('contact.email'))
                    <p class="label" style="margin-top:40px">{{ setting('contact.agent') }}</p>
                    <a class="serif" style="font-size:24px" href="mailto:{{ $email }}">{{ $email }}</a>
                @endif
            </div>
        </div>
    </section>
@endsection
