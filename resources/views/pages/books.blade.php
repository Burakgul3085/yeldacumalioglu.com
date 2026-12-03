@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.books')" :label="__('site.books')" />

    <section class="section" style="padding-top:50px">
        <div class="wrap">
            <form class="filters" method="get">
                <a href="{{ lroute('books.index') }}" @class(['on' => ! request('ev')])>{{ __('site.all') }}</a>
                @foreach ($imprints as $m)
                    <a href="{{ lroute('books.index', array_filter(['ev' => $m->slug, 'q' => request('q')])) }}" @class(['on' => request('ev') === $m->slug])>{{ $m->name }}</a>
                @endforeach
                <div class="search-inline">
                    @if (request('ev')) <input type="hidden" name="ev" value="{{ request('ev') }}"> @endif
                    <label for="bq" class="visually-hidden">{{ __('site.book.search_placeholder') }}</label>
                    <input id="bq" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('site.book.search_placeholder') }}">
                    <button class="icon-btn" style="border:0" aria-label="{{ __('site.search') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></button>
                </div>
            </form>

            @if ($books->isEmpty())
                <p class="serif" style="font-size:24px;font-style:italic">{{ __('site.no_results') }}</p>
            @else
                <div class="book-grid">
                    @foreach ($books as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
                <x-pager :paginator="$books" />
            @endif
        </div>
    </section>
@endsection
