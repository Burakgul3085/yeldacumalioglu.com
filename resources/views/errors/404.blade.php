@php
    app()->setLocale(request()->segment(1) === 'en' ? 'en' : 'tr');
    app(\App\Support\Seo::class)->noindex = true;
    app(\App\Support\Seo::class)->title = __('site.not_found');
@endphp
@extends('layouts.site')

@section('content')
    <section class="page-hero" style="min-height:80vh;border:0">
        <div class="wrap">
            <span class="label label-gold">404 · Errata</span>
            <h1 style="margin-top:24px">{{ __('site.not_found') }}</h1>
            <p class="lede">{{ __('site.not_found_text') }}</p>
            <a href="{{ lroute('home') }}" class="btn">{{ __('site.home') }} <x-arrow /></a>
        </div>
    </section>
@endsection
