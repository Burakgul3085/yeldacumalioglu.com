@extends('layouts.site')

@section('content')
    <x-page-hero :title="$collection->t('title')" :label="__('site.archive')">
        @if ($d = $collection->t('description'))
            <div class="prose fade" style="margin-top:30px;max-width:680px;color:var(--ink-soft)">{!! $d !!}</div>
        @endif
    </x-page-hero>

    <section class="section" style="padding-top:60px">
        <div class="wrap">
            @if ($collection->visibility !== 'public')
                <p class="notice">{{ $collection->visibility === 'private' ? __('site.archive_private') : __('site.archive_unlisted') }}</p>
            @endif
            <div class="archive-grid">
                @foreach ($items as $item)
                    <x-archive-clip :item="$item" :tape="false" :token="$item->visibility === 'unlisted' ? $item->share_token : null" />
                @endforeach
            </div>
            <x-pager :paginator="$items" />
            <a href="{{ lroute('archive.index') }}" class="btn">{{ __('site.archive') }} <x-arrow /></a>
        </div>
    </section>
@endsection
