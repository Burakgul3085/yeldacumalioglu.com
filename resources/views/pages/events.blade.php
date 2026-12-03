@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.events')" :label="__('site.events')" />

    @if ($upcoming->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <x-sec-head :heading="__('site.events_upcoming')" />
                <div style="border-top:1px solid var(--ink)">
                    @foreach ($upcoming as $e) @include('partials.event-row', ['e' => $e]) @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section @if ($upcoming->isNotEmpty()) tight @endif">
        <div class="wrap">
            <x-sec-head :heading="__('site.events_past')" />
            <div style="border-top:1px solid var(--ink)">
                @forelse ($past as $e)
                    @include('partials.event-row', ['e' => $e])
                @empty
                    <p class="label" style="padding:30px 0">{{ __('site.empty') }}</p>
                @endforelse
            </div>
            <x-pager :paginator="$past" />
        </div>
    </section>
@endsection
