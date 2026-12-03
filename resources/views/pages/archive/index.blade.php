@extends('layouts.site')

@section('content')
    <x-page-hero :title="__('site.archive')" :label="__('site.archive')" :lede="__('site.archive_intro')" />

    @if ($collections->isNotEmpty())
        <section class="section" style="padding-bottom:40px">
            <div class="wrap">
                <x-sec-head :heading="__('site.archive_collections')" />
                <div class="collections">
                    @foreach ($collections as $c)
                        <a href="{{ lroute('archive.collection', $c->slug) }}" class="collection-card fade">
                            <div class="stack" aria-hidden="true">
                                <div></div><div></div>
                                <div>@if ($img = $c->imageUrl('cover', 'medium')) <img src="{{ $img }}" alt="" loading="lazy"> @endif</div>
                            </div>
                            <span class="label label-gold">{{ __('site.archive_items', ['count' => $c->items_count]) }}</span>
                            <h3>{{ $c->t('title') }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section" style="padding-top:60px">
        <div class="wrap">
            <x-sec-head :heading="__('site.archive_all')" />
            <form class="filters" method="get">
                <a href="{{ lroute('archive.index', array_filter(['yil' => request('yil'), 'q' => request('q')])) }}" @class(['on' => ! request('tur')])>{{ __('site.all') }}</a>
                @foreach ((app()->getLocale() === 'en' ? \App\Models\ArchiveItem::TYPES_EN : \App\Models\ArchiveItem::TYPES) as $key => $label)
                    <a href="{{ lroute('archive.index', array_filter(['tur' => $key, 'yil' => request('yil'), 'q' => request('q')])) }}" @class(['on' => request('tur') === $key])>{{ $label }}</a>
                @endforeach
                @if ($years->isNotEmpty())
                    <label class="visually-hidden" for="yil">{{ __('site.archive_year') }}</label>
                    <select id="yil" name="yil" onchange="this.form.submit()">
                        <option value="">{{ __('site.archive_year') }}</option>
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((string) request('yil') === (string) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                @endif
                @if (request('tur')) <input type="hidden" name="tur" value="{{ request('tur') }}"> @endif
                <div class="search-inline">
                    <label for="aq" class="visually-hidden">{{ __('site.archive_search') }}</label>
                    <input id="aq" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('site.archive_search') }}">
                </div>
            </form>

            @if ($items->isEmpty())
                <p class="serif" style="font-size:24px;font-style:italic">{{ __('site.no_results') }}</p>
            @else
                <div class="archive-grid">
                    @foreach ($items as $item)
                        <x-archive-clip :item="$item" :tape="false" />
                    @endforeach
                </div>
                <x-pager :paginator="$items" />
            @endif
        </div>
    </section>
@endsection
