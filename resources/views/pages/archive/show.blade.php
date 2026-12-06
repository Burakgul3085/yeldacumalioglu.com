@extends('layouts.site')

@php
    $files = $item->getMedia('files');
    $title = (string) $item->t('title');
    $render = function ($m) use ($item, $title) {
        $mime = (string) $m->mime_type;
        if (str_starts_with($mime, 'image/')) {
            $src = $m->hasGeneratedConversion('large') ? $item->fileUrl($m, 'large') : $item->fileUrl($m);
            return '<img src="'.e($src).'" alt="'.e($title).'">';
        }
        if ($mime === 'application/pdf') {
            return '<iframe class="doc" src="'.e($item->fileUrl($m)).'#view=FitH" title="'.e($title).'"></iframe>';
        }
        if (str_starts_with($mime, 'video/')) {
            return '<video controls preload="metadata" src="'.e($item->fileUrl($m)).'"></video>';
        }
        if (str_starts_with($mime, 'audio/')) {
            return '<audio controls preload="metadata" src="'.e($item->fileUrl($m)).'"></audio>';
        }
        return '<p class="label ar-file-name">'.e($m->file_name).'</p>';
    };
    $embed = null;
    if ($item->embed_url) {
        if (preg_match('~(?:youtu\.be/|v=|embed/)([\w-]{11})~', $item->embed_url, $mm)) {
            $embed = 'https://www.youtube-nocookie.com/embed/'.$mm[1];
        } elseif (preg_match('~vimeo\.com/(\d+)~', $item->embed_url, $mm)) {
            $embed = 'https://player.vimeo.com/video/'.$mm[1].'?dnt=1';
        }
    }
    $hasMedia = $embed || $files->isNotEmpty();
    $desc = trim((string) $item->t('description'));
    $downloads = $files->filter(fn ($m) => ! str_starts_with((string) $m->mime_type, 'image/'));
@endphp

@section('content')
<div class="arp">
    <section class="ai">
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('archive.index') }}">{{ __('site.archive') }}</a>
                @foreach ($item->collections as $c)
                    <span class="label">/</span><a class="label label-gold" href="{{ lroute('archive.collection', $c->slug) }}">{{ $c->t('title') }}</a>
                @endforeach
            </div>

            @if ($item->visibility !== 'public')
                <p class="ar-note fade">{{ $item->visibility === 'private' ? __('site.archive_private') : __('site.archive_unlisted') }}</p>
            @endif

            <div class="ai-grid">
                {{-- ışıklı masa: belge / görsel --}}
                <div class="ai-stage fade">
                    @if ($hasMedia)
                        <div class="ai-viewer" data-viewer>
                            <div class="ai-mount" data-main>
                                @if ($embed)
                                    <div class="ai-embed"><iframe src="{{ $embed }}" allow="fullscreen; picture-in-picture" allowfullscreen title="{{ $title }}"></iframe></div>
                                @else
                                    {!! $render($files->first()) !!}
                                @endif
                            </div>
                            @if (! $embed && $files->count() > 1)
                                <div class="ai-thumbs">
                                    @foreach ($files as $m)
                                        <button type="button" data-thumb @class(['on' => $loop->first]) aria-label="{{ $loop->iteration }} / {{ $files->count() }}">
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
                    @else
                        <div class="ai-object"><x-archive-face :item="$item" size="large" /></div>
                    @endif
                </div>

                {{-- arşiv fişi --}}
                <article class="ai-card fade">
                    <header>
                        <span class="ar-no">No. {{ $item->accession() }}</span>
                        <span class="label label-gold">{{ $item->typeLabel() }}</span>
                    </header>
                    <h1>{{ $title }}</h1>
                    @if ($item->dateLabel())<p class="ai-date">{{ $item->dateLabel() }}@if ($item->location)<span> · {{ $item->location }}</span>@endif</p>@endif

                    @if ($desc !== '')
                        <div class="ai-prose">{!! $desc !!}</div>
                    @endif

                    <dl class="ai-dl">
                        @if (! $item->dateLabel() && $item->location)<div><dt>{{ __('site.archive_location') }}</dt><dd>{{ $item->location }}</dd></div>@endif
                        @if ($item->people->isNotEmpty())
                            <div><dt>{{ __('site.archive_people') }}</dt><dd>
                                @foreach ($item->people as $p)<a href="{{ lroute('people.show', $p->slug) }}">{{ $p->name }}</a>@if (! $loop->last), @endif @endforeach
                            </dd></div>
                        @endif
                        @if ($item->source)
                            <div><dt>{{ __('site.archive_source') }}</dt><dd>
                                @if ($item->source_url)<a href="{{ $item->source_url }}" target="_blank" rel="noopener">{{ $item->source }} ↗</a>@else{{ $item->source }}@endif
                            </dd></div>
                        @endif
                        @if ($item->collections->isNotEmpty())
                            <div><dt>{{ __('site.archive_page.albums_label') }}</dt><dd>
                                @foreach ($item->collections as $c)<a href="{{ lroute('archive.collection', $c->slug) }}">{{ $c->t('title') }}</a>@if (! $loop->last), @endif @endforeach
                            </dd></div>
                        @endif
                        @if ($item->credit)<div><dt>©</dt><dd class="ai-credit">{{ $item->credit }}</dd></div>@endif
                    </dl>

                    @if ($item->tags->isNotEmpty())
                        <ul class="ai-tags">@foreach ($item->tags as $t)<li class="label">{{ $t->name }}</li>@endforeach</ul>
                    @endif

                    {{-- Basında bağlantısı --}}
                    @foreach ($item->pressItems as $p)
                        <a class="ai-press" href="{{ $p->url ?: lroute('press.index').'#arsiv' }}" @if ($p->url) target="_blank" rel="noopener" @endif>
                            <span class="label label-gold">{{ __('site.archive_page.in_press') }}</span>
                            <b>{{ $p->outlet }}</b>
                            <i>{{ $p->typeLabel() }}@if ($p->published_on) · {{ $p->published_on->translatedFormat('j F Y') }}@endif</i>
                            <span class="ai-press-go" aria-hidden="true"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor"><path d="M2 10 10 2M4 2h6v6"/></svg></span>
                        </a>
                    @endforeach

                    @if ($downloads->isNotEmpty())
                        <div class="ai-actions">
                            @foreach ($downloads as $m)
                                @php $u = $item->fileUrl($m); @endphp
                                <a class="btn-solid" href="{{ $u }}{{ str_contains($u, '?') ? '&' : '?' }}download=1">{{ __('site.archive_download') }} <span class="ai-ext">{{ strtoupper(pathinfo($m->file_name, PATHINFO_EXTENSION)) }}</span></a>
                            @endforeach
                        </div>
                    @endif
                    <span class="ai-hole" aria-hidden="true"></span>
                </article>
            </div>
        </div>
    </section>

    {{-- önceki / sonraki kayıt --}}
    @if ($newer || $older)
        <nav @class(['ai-pn', 'is-single' => ! ($newer && $older)]) aria-label="{{ __('site.archive') }}">
            <div class="wrap ai-pn-grid">
                @foreach (array_filter(['older' => $older, 'newer' => $newer]) as $dir => $o)
                    <a class="ai-pn-{{ $dir }} fade" href="{{ lroute('archive.show', $o->slug) }}">
                        <span class="ai-pn-face"><x-archive-face :item="$o" size="thumb" /></span>
                        <span class="ai-pn-text">
                            <span class="label label-gold">{{ __('site.archive_page.'.$dir) }}</span>
                            <b>{{ $o->t('title') }}</b>
                            <i>{{ collect(['No. '.$o->accession(), $o->typeLabel(), $o->dateLabel()])->filter()->join(' · ') }}</i>
                        </span>
                    </a>
                @endforeach
            </div>
        </nav>
    @endif

    @if ($siblings->isNotEmpty())
        <section class="ar-list ar-more">
            <div class="wrap">
                <header class="ar-head fade">
                    <span class="label label-gold">{{ __('site.archive_page.albums_label') }}</span>
                    <h2>{{ emphasis(__('site.archive_page.more_title')) }}</h2>
                </header>
                <div class="ar-grid ar-grid-wide">
                    @foreach ($siblings as $s)
                        <x-archive-card :item="$s" style="--k: {{ $loop->index }}" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
