@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.people')" :label="__('site.people')" />

    @if ($discoveries->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <x-sec-head :heading="__('site.discoveries')" />
                <p class="serif fade" style="font-size:24px;font-style:italic;max-width:640px;margin:-30px 0 50px;color:var(--ink-soft)">{{ __('site.discoveries_intro') }}</p>
                <div class="people-grid">
                    @foreach ($discoveries as $person) @include('partials.person-card', ['person' => $person]) @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="section @if ($discoveries->isNotEmpty()) tight @endif">
            <div class="wrap">
                <x-sec-head :heading="__('site.also_published')" />
                <div class="name-cloud fade">
                    @foreach ($others as $p)
                        <a href="{{ lroute('people.show', $p->slug) }}">{{ $p->name }}</a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
