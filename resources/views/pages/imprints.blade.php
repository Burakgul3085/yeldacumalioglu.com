@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.imprints')" :label="__('site.imprints')" />

    <section class="section">
        <div class="wrap">
            <div class="imprint-list">
                @forelse ($imprints as $m)
                    <a href="{{ lroute('imprints.show', $m->slug) }}" class="imprint-row fade">
                        <span class="swatch" style="background:{{ $m->color }}" aria-hidden="true"></span>
                        <div>
                            <span class="label label-gold">No. {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} @if ($m->founded_year) · {{ $m->founded_year }} @endif</span>
                            <h2>{{ $m->name }}</h2>
                            @if ($m->t('tagline')) <span class="label" style="display:block;margin-top:14px">{{ $m->t('tagline') }}</span> @endif
                        </div>
                        <div class="desc" style="color:var(--ink-soft)">{!! $m->t('description') !!}
                            @if ($m->books_count) <p class="label" style="margin-top:16px">{{ __('site.books_count', ['count' => $m->books_count]) }}</p> @endif
                        </div>
                        @if ($logo = $m->getFirstMediaUrl('logo'))
                            @php($logoH = logo_height($m->getFirstMedia('logo'), 58, 30, 76))
                            <span class="logo">
                                <img class="brand-logo logo-day" src="{{ $logo }}" style="height: {{ $logoH }}px" alt="{{ $m->name }} logosu" loading="lazy">
                                @if ($logoDark = $m->getFirstMediaUrl('logo_dark'))
                                    <img class="brand-logo logo-night" src="{{ $logoDark }}" style="height: {{ $logoH }}px" alt="" aria-hidden="true" loading="lazy">
                                @endif
                            </span>
                        @else
                            <span></span>
                        @endif
                    </a>
                @empty
                    <p class="label" style="padding:40px 0">{{ __('site.empty') }}</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
