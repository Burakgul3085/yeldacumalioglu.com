@extends('layouts.site')

@section('content')
    <x-page-hero :title="$title" :label="$title" />
    <section class="section">
        <div class="wrap-narrow">
            <div class="prose" style="font-size:19px">{!! $body ?: '<p>'.e(__('site.empty')).'</p>' !!}</div>
        </div>
    </section>
@endsection
