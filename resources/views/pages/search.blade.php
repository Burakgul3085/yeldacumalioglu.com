@extends('layouts.site')

@section('content')
    <section class="page-hero">
        <div class="wrap">
            <form method="get" style="display:flex;border-bottom:1px solid var(--ink);max-width:900px" role="search">
                <label for="sq" class="visually-hidden">{{ __('site.search') }}</label>
                <input id="sq" type="search" name="q" value="{{ $q }}" placeholder="{{ __('site.search_placeholder') }}" autofocus
                       style="flex:1;background:none;border:0;outline:none;font-family:var(--serif);font-weight:300;font-size:clamp(40px,6vw,84px);min-width:0">
            </form>
            @if ($q !== '')
                <p class="label" style="margin-top:20px">{{ mb_strlen($q) < 2 ? __('site.search_min') : __('site.search_results', ['q' => $q]) }}</p>
            @endif
        </div>
    </section>

    @if (! empty($results))
        @php $total = collect($results)->sum(fn ($c) => $c->count()); @endphp
        <section class="section" style="padding-top:60px">
            <div class="wrap">
                @if ($total === 0)
                    <p class="serif" style="font-size:26px;font-style:italic">{{ __('site.no_results') }}</p>
                @endif

                @if ($results['books']->isNotEmpty())
                    <x-sec-head :heading="__('site.books')" />
                    <div class="book-grid" style="margin-bottom:100px">
                        @foreach ($results['books'] as $book) <x-book-card :book="$book" /> @endforeach
                    </div>
                @endif

                @if ($results['posts']->isNotEmpty())
                    <x-sec-head :heading="__('site.writings')" />
                    <div class="essay-list" style="margin-bottom:100px">
                        @foreach ($results['posts'] as $post)
                            <a href="{{ lroute('writings.show', $post->slug) }}"><span class="label">{{ $post->published_at?->translatedFormat('Y') }}</span><h3>{{ $post->t('title') }}</h3></a>
                        @endforeach
                    </div>
                @endif

                @if ($results['archive']->isNotEmpty())
                    <x-sec-head :heading="__('site.archive')" />
                    <div class="archive-grid" style="margin-bottom:100px">
                        @foreach ($results['archive'] as $item) <x-archive-clip :item="$item" :tape="false" /> @endforeach
                    </div>
                @endif

                @if ($results['press']->isNotEmpty())
                    <x-sec-head :heading="__('site.press')" />
                    <div class="press-list" style="margin-bottom:100px">
                        @foreach ($results['press'] as $p) @include('partials.press-row', ['p' => $p]) @endforeach
                    </div>
                @endif

                @if ($results['people']->isNotEmpty())
                    <x-sec-head :heading="__('site.people')" />
                    <div class="name-cloud">
                        @foreach ($results['people'] as $p) <a href="{{ lroute('people.show', $p->slug) }}">{{ $p->name }}</a> @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
@endsection
