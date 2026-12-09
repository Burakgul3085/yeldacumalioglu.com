@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.unsubscribe_title')" :lede="__('site.unsubscribe_text', ['email' => $sub->email])">
        <form method="post" action="{{ lroute('newsletter.unsubscribe.confirm', ['token' => $sub->token]) }}">
            @csrf
            <button type="submit" class="btn">{{ __('site.unsubscribe_button') }} <x-arrow /></button>
        </form>
    </x-page-hero>
@endsection
