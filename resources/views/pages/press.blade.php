@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.press')" :label="__('site.press')" />
    <section class="section">
        <div class="wrap">
            <div class="press-list">
                @forelse ($items as $p)
                    @include('partials.press-row', ['p' => $p])
                @empty
                    <p class="label" style="padding:30px 0">{{ __('site.empty') }}</p>
                @endforelse
            </div>
            <x-pager :paginator="$items" />
        </div>
    </section>
@endsection
