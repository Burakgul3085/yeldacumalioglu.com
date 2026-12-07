@extends('layouts.site')

@php
    $files = $item->getMedia('files');
    $title = trim((string) $item->t('title'));
    $heading = $title ?: ($album ? __('site.archive_page.photo_n', ['n' => $position ?? 1]) : __('site.archive'));
    $embed = $item->embedSrc();
    $desc = trim((string) $item->t('description'));
    $meta = collect([$item->dateLabel(), $item->location])->filter()->join(' · ');
    $link = fn (\App\Models\ArchiveItem $i) => lroute('archive.show', array_filter(['item' => $i->slug, 'k' => $token]));
    $render = function ($m) use ($item, $heading, $token) {
        $mime = (string) $m->mime_type;
        $src = $item->fileUrl($m, null, $token);
        return match (true) {
            str_starts_with($mime, 'image/') => '<img src="'.e($m->hasGeneratedConversion('large') ? $item->fileUrl($m, 'large', $token) : $src).'" alt="'.e($heading).'">',
            $mime === 'application/pdf' => '<iframe class="doc" src="'.e($src).'#view=FitH" title="'.e($heading).'"></iframe>',
            str_starts_with($mime, 'video/') => '<video controls preload="metadata" src="'.e($src).'"></video>',
            str_starts_with($mime, 'audio/') => '<audio controls preload="metadata" src="'.e($src).'"></audio>',
            default => '<p class="label ar-file-name">'.e($m->file_name).'</p>',
        };
    };
    $downloads = $files->filter(fn ($m) => ! str_starts_with((string) $m->mime_type, 'image/'));
@endphp

@section('content')
<div class="arp">
    <section class="ai" @if ($prev || $next) data-keynav @endif>
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('archive.index') }}">{{ __('site.archive') }}</a>
                @if ($album)<span class="label">/</span><a class="label label-gold" href="{{ $album->url($token) }}">{{ $album->t('title') }}</a>@endif
            </div>

            @if (! $item->isOnSite() && auth()->check())
                <p class="ar-note fade">{{ __('site.archive_private') }}</p>
            @endif

            <div class="ai-grid">
                <div class="ai-stage fade">
                    @if ($embed || $files->isNotEmpty())
                        <div class="ai-viewer" data-viewer>
                            <div class="ai-mount" data-main>
                                <svg class="ai-hang" viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40 L50 3 L100 40" vector-effect="non-scaling-stroke"/></svg>
                                <span class="ai-nail" aria-hidden="true"></span>
                                @if ($embed)
                                    <div class="ai-embed"><iframe src="{{ $embed }}" allow="fullscreen; picture-in-picture" allowfullscreen title="{{ $heading }}"></iframe></div>
                                @else
                                    {!! $render($files->first()) !!}
                                @endif
                                <i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i>
                            </div>
                            @if (! $embed && $files->count() > 1)
                                <div class="ai-thumbs">
                                    @foreach ($files as $m)
                                        <button type="button" data-thumb @class(['on' => $loop->first]) aria-label="{{ $loop->iteration }} / {{ $files->count() }}">
                                            @if ($m->hasGeneratedConversion('thumb'))
                                                <img src="{{ $item->fileUrl($m, 'thumb', $token) }}" alt="" loading="lazy">
                                            @else
                                                <span class="label">{{ strtoupper(pathinfo($m->file_name, PATHINFO_EXTENSION)) }}</span>
                                            @endif
                                            <template>{!! $render($m) !!}<i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i><i class="ar-corner" aria-hidden="true"></i></template>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="ai-object"><x-archive-face :item="$item" size="large" /></div>
                    @endif
                </div>

                <article class="ai-card fade">
                    @if ($position && $count > 1)
                        <span class="ai-num" aria-hidden="true">{{ str_pad($position, 2, '0', STR_PAD_LEFT) }}<small>/ {{ str_pad($count, 2, '0', STR_PAD_LEFT) }}</small></span>
                    @endif
                    <header>
                        <span class="label label-gold">{{ $album ? $album->t('title') : __('site.archive') }}</span>
                        @if ($position && $count > 1)<span class="ar-no">{{ __('site.archive_page.of', ['n' => $position, 'total' => $count]) }}</span>@endif
                    </header>
                    <h1>{{ $heading }}</h1>
                    @if ($meta !== '')<p class="ai-date"><span class="ai-dash" aria-hidden="true"></span>{{ $meta }}</p>@endif

                    @if ($desc !== '')
                        <div class="ai-prose">{!! $desc !!}</div>
                    @endif

                    @if ($item->people->isNotEmpty() || $item->source || $item->credit)
                        <dl class="ai-dl">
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
                            @if ($item->credit)<div><dt>©</dt><dd class="ai-credit">{{ $item->credit }}</dd></div>@endif
                        </dl>
                    @endif

                    @if ($item->tags->isNotEmpty())
                        <ul class="ai-tags">@foreach ($item->tags as $t)<li class="label">{{ $t->t('name') }}</li>@endforeach</ul>
                    @endif

                    @if ($downloads->isNotEmpty())
                        <div class="ai-actions">
                            @foreach ($downloads as $m)
                                @php $u = $item->fileUrl($m, null, $token); @endphp
                                <a class="btn-solid" href="{{ $u }}{{ str_contains($u, '?') ? '&' : '?' }}download=1">{{ __('site.archive_page.download') }} <span class="ai-ext">{{ strtoupper(pathinfo($m->file_name, PATHINFO_EXTENSION)) }}</span></a>
                            @endforeach
                        </div>
                    @endif

                    @if ($prev || $next)
                        <nav class="ai-step" aria-label="{{ $album?->t('title') }}">
                            @if ($prev)
                                @php $pt = $prev->previewUrl('thumb', $token); @endphp
                                <a href="{{ $link($prev) }}" rel="prev">
                                    <span class="ai-arrow" aria-hidden="true">←</span>
                                    @if ($pt)<img src="{{ $pt }}" alt="" style="--r: {{ $prev->ratio() }}" loading="lazy" decoding="async">@endif
                                    <span>{{ __('site.archive_page.prev') }}</span>
                                </a>
                            @else
                                <span></span>
                            @endif
                            @if ($next)
                                @php $nt = $next->previewUrl('thumb', $token); @endphp
                                <a href="{{ $link($next) }}" rel="next">
                                    <span>{{ __('site.archive_page.next') }}</span>
                                    @if ($nt)<img src="{{ $nt }}" alt="" style="--r: {{ $next->ratio() }}" loading="lazy" decoding="async">@endif
                                    <span class="ai-arrow" aria-hidden="true">→</span>
                                </a>
                            @endif
                        </nav>
                        <p class="ai-keys">{{ __('site.archive_page.keys') }}</p>
                    @endif
                </article>
            </div>

            @if ($strip->count() > 1)
                <nav class="ai-strip fade" aria-label="{{ __('site.archive_page.from_album') }}">
                    <span class="label label-gold">{{ __('site.archive_page.from_album') }}</span>
                    <ol class="ai-strip-row" data-strip>
                        @foreach ($strip as $s)
                            @php $st = $s->previewUrl('thumb', $token); $cur = $s->id === $item->id; @endphp
                            <li>
                                <a href="{{ $link($s) }}" @if ($cur) aria-current="page" @endif aria-label="{{ trim((string) $s->t('title')) ?: __('site.archive_page.photo_n', ['n' => $loop->iteration]) }}">
                                    @if ($st)
                                        <img src="{{ $st }}" alt="" style="--r: {{ $s->ratio() }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="ai-strip-doc">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            @if ($album)
                <div class="ar-back fade">
                    <a class="btn" href="{{ $album->url($token) }}">{{ $album->t('title') }} <x-arrow /></a>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
