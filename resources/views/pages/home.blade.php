@extends('layouts.site')

@section('content')
    @if (empty($blocks))
        <section class="page-hero"><div class="wrap"><h1>{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</h1><p class="lede">{{ __('site.empty') }}</p></div></section>
    @else
        @include('blocks.render', ['blocks' => $blocks])
    @endif
@endsection
