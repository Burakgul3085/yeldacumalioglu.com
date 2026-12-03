@extends('layouts.site')

@section('content')
    @php
        $files = $item->getMedia('files');
        $render = function ($m) use ($item) {
            $mime = (string) $m->mime_type;
            if (str_starts_with($mime, 'image/')) {
                $src = $m->hasGeneratedConversion('large') ? $item->fileUrl($m, 'large') : $item->fileUrl($m);
                return '<img src="'.e($src).'" alt="'.e($item->t('title')).'">';
            }
            if ($mime === 'application/pdf') {
                return '<iframe class="doc" src="'.e($item->fileUrl($m)).'#view=FitH" title="'.e($item->t('title')).'"></iframe>';
            }
            if (str_starts_with($mime, 'video/')) {
                return '<video controls preload="metadata" src="'.e($item->fileUrl($m)).'"></video>';
            }
            if (str_starts_with($mime, 'audio/')) {
                return '<audio controls preload="metadata" src="'.e($item->fileUrl($m)).'"></audio>';
            }
            return '<p class="label" style="padding:40px;text-align:center">'.e($m->file_name).'</p>';
        };
        $embed = null;
        if ($item->embed_url) {
            if (preg_match('~(?:youtu\.be/|v=|embed/)([\w-]{11})~', $item->embed_url, $mm)) {
                $embed = 'https://www.youtube-nocookie.com/embed/'.$mm[1];
            } elseif (preg_match('~vimeo\.com/(\d+)~', $item->embed_url, $mm)) {
                $embed = 'https://player.vimeo.com/video/'.$mm[1].'?dnt=1';
            }
        }
    @endphp

    <div class="wrap" style="padding-top:150px">
        <div class="crumb fade" style="display:flex;gap:10px;margin-bottom:34px;flex-wrap:wrap">
            <a class="label" href="{{ lroute('archive.index') }}">{{ __('site.archive') }}</a>
            @foreach ($item->collections as $c)
                <span class="label">/</span><a class="label label-gold" href="{{ lroute('archive.collection', $c->slug) }}">{{ $c->t('title') }}</a>
            @endforeach
        </div>

        @if ($item->visibility !== 'public')
            <p class="notice">{{ $item->visibility === 'private' ? __('site.archive_private') : __('site.archive_unlisted') }}</p>
        @endif

        <div class="item-layout">
            <div class="viewer fade" data-viewer>
                <div data-main>
                    @if ($embed)
                        <div class="embed"><iframe src="{{ $embed }}" allow="fullscreen; picture-in-picture" allowfullscreen title="{{ $item->t('title') }}"></iframe></div>
                    @elseif ($files->isNotEmpty())
                        {!! $render($files->first()) !!}
                    @else
                        <div style="padding:80px;display:grid;place-items:center;color:var(--gold)"><x-archive-icon :type="$item->type" style="width:60px;height:60px" /></div>
                    @endif
                </div>
                @if ($files->count() > 1)
                    <div class="thumbs">
                        @foreach ($files as $m)
                            <button type="button" data-thumb @class(['on' => $loop->first]) aria-label="{{ $loop->iteration }}">
                                @if ($m->hasGeneratedConversion('thumb'))
                                    <img src="{{ $item->fileUrl($m, 'thumb') }}" alt="" loading="lazy">
                                @else
                                    <span class="label">{{ strtoupper(pathinfo($m->file_name, PATHINFO_EXTENSION)) }}</span>
                                @endif
                                <template>{!! $render($m) !!}</template>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <span class="label label-gold fade">{{ $item->typeLabel() }}</span>
                <h1 class="serif fade" style="font-weight:300;font-size:clamp(40px,4.6vw,68px);line-height:1.02;margin:14px 0 30px">{{ $item->t('title') }}</h1>
                @if ($d = $item->t('description'))
                    <div class="prose fade" style="font-size:21px;margin-bottom:40px">{!! $d !!}</div>
                @endif
                <dl class="dl fade">
                    @if ($item->dateLabel()) <div><dt>{{ __('site.archive_year') }}</dt><dd>{{ $item->dateLabel() }}</dd></div> @endif
                    @if ($item->location) <div><dt>{{ __('site.archive_location') }}</dt><dd>{{ $item->location }}</dd></div> @endif
                    @if ($item->people->isNotEmpty()) <div><dt>{{ __('site.archive_people') }}</dt><dd>{{ $item->people->pluck('name')->join(', ') }}</dd></div> @endif
                    @if ($item->source) <div><dt>{{ __('site.archive_source') }}</dt><dd>
                        @if ($item->source_url) <a href="{{ $item->source_url }}" target="_blank" rel="noopener" style="border-bottom:1px solid var(--gold)">{{ $item->source }}</a> @else {{ $item->source }} @endif
                    </dd></div> @endif
                    @if ($item->credit) <div><dt>©</dt><dd style="font-size:16px">{{ $item->credit }}</dd></div> @endif
                </dl>
                @foreach ($files->filter(fn ($m) => $m->mime_type === 'application/pdf') as $m)
                    <a href="{{ $item->fileUrl($m) }}{{ str_contains($item->fileUrl($m), '?') ? '&' : '?' }}download=1" class="btn">{{ __('site.archive_download') }} <x-arrow /></a>
                @endforeach
            </div>
        </div>
    </div>

    @if ($siblings->isNotEmpty())
        <section class="section">
            <div class="wrap">
                <x-sec-head :heading="__('site.archive_more')" />
                <div class="archive-board">
                    @foreach ($siblings->take(3) as $s)
                        <x-archive-clip :item="$s" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
