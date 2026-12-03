@extends('layouts.site')

@section('content')
    <x-page-hero :title="$title" :lede="$text">
        <a href="{{ lroute('home') }}" class="btn">{{ __('site.home') }} <x-arrow /></a>
    </x-page-hero>
@endsection
