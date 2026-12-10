@extends('layouts.site')

@php
    $desc = trim((string) $album->t('description'));
    $list = $items->getCollection();
    $total = $items->total();
    // fotoğraf sayısı azsa satırlar daha yüksek kurulur (galeri boş görünmesin)
    $rowH = $total <= 2 ? 460 : ($total <= 5 ? 360 : 300);
    $hasCaps = $list->contains(fn ($i) => trim((string) $i->t('title')) !== '' || $i->dateLabel());
    $offset = ($items->currentPage() - 1) * $items->perPage();
@endphp

@section('content')
<div class="arp">
    {{-- ============ Albümün açılış sayfası: albümün kendisi ve hikâyesi ============ --}}
    <section class="ab-hero">
        <span class="ab-ghost" aria-hidden="true">{{ roman($number) }}</span>
        <div class="wrap ab-hero-grid">
            <div class="ab-hero-book fade" aria-hidden="true">
                <x-album-book :album="$album" :n="$number" />
            </div>
            <div class="ab-hero-text">
                <div class="crumb fade">
                    <a class="label" href="{{ lroute('archive.index') }}">{{ __('site.archive') }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.archive_page.album') }} {{ roman($number) }}</span>
                </div>
                <h1 class="ab-title ar-reveal fade"><span class="ar-curtain">{{ $album->t('title') }}</span></h1>
                <p class="ab-meta fade">
                    <span>{{ __('site.archive_page.count', ['count' => $total]) }}</span>
                    @if ($span)<span>{{ $span }}</span>@endif
                </p>
                <span class="ar-orn ab-orn fade" aria-hidden="true"><i></i>✦<i></i></span>
                @if ($desc !== '')
                    <div class="ab-story fade">{{ safe_html($desc) }}</div>
                @endif
                @if ($album->visibility !== 'public')
                    <p class="ar-note fade">{{ $album->visibility === 'private' ? __('site.archive_page.album_private') : __('site.archive_page.album_unlisted') }}</p>
                @endif
                @if ($list->isNotEmpty())
                    <a class="ar-down ab-down fade" href="#fotograflar"><i aria-hidden="true"></i>{{ __('site.archive_page.view_photos') }} <span aria-hidden="true">↓</span></a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Galeri ============ --}}
    <section class="ab-list" id="fotograflar">
        <div class="wrap">
            @if ($list->isEmpty())
                <div class="ar-none fade">
                    <span class="ar-orn" aria-hidden="true"><i></i>✦<i></i></span>
                    <p>{{ __('site.archive_page.empty') }}</p>
                </div>
            @else
                <header class="ab-gal-head fade">
                    <i aria-hidden="true"></i>
                    <span class="label label-gold">{{ __('site.archive_page.pages') }}</span>
                    <span class="ab-gal-count">{{ __('site.archive_page.count', ['count' => $total]) }}</span>
                    <i aria-hidden="true"></i>
                </header>
                <ul @class(['ab-gallery', 'has-caps' => $hasCaps]) style="--h: {{ $rowH }}px" data-album-gallery data-total="{{ $total }}"
                    data-l-prev="{{ __('site.archive_page.prev') }}" data-l-next="{{ __('site.archive_page.next') }}"
                    data-l-close="{{ __('site.archive_page.close') }}" data-l-details="{{ __('site.archive_page.details') }}"
                    data-l-of="{{ __('site.archive_page.of', ['n' => '{n}', 'total' => '{total}']) }}">
                    @foreach ($list as $i)
                        @php
                            $title = trim((string) $i->t('title'));
                            $date = $i->dateLabel();
                            $meta = collect([$date, $i->location])->filter()->join(' · ');
                            $note = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $i->t('description'))));
                            $img = $i->previewUrl('large', $token);
                            $embed = $i->embedSrc();
                            $kind = $embed ? 'video' : ($img ? 'img' : 'doc');
                            $ratio = $img ? $i->ratio() : ($kind === 'video' ? 1.7778 : 0.78);
                            $url = lroute('archive.show', array_filter(['item' => $i->slug, 'k' => $token]));
                            $n = $offset + $loop->iteration;
                            $label = $title ?: __('site.archive_page.photo_n', ['n' => $n]);
                        @endphp
                        <li class="ab-ph fade" style="--r: {{ $ratio }}; --k: {{ $loop->index % 6 }}">
                            <a class="ab-open" href="{{ $url }}" aria-label="{{ $label }}"
                               data-kind="{{ $kind }}" data-src="{{ $img ?: '' }}" data-embed="{{ $embed ?: '' }}"
                               data-title="{{ $title }}" data-meta="{{ $meta }}" data-note="{{ \Illuminate\Support\Str::limit($note, 420) }}" data-n="{{ $n }}">
                                <span class="ab-frame">
                                    @if ($img)
                                        <img src="{{ $i->previewUrl('medium', $token) }}" alt="{{ $title }}" loading="lazy" decoding="async">
                                    @else
                                        <x-archive-face :item="$i" />
                                    @endif
                                    @if ($kind === 'img')
                                        <span class="ab-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg></span>
                                    @endif
                                    @if ($kind === 'video')
                                        <span class="ab-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l10.5-6.5z"/></svg></span>
                                    @endif
                                </span>
                                @if ($hasCaps)
                                    <span class="ab-cap"><i class="ab-no">{{ str_pad($n, 2, '0', STR_PAD_LEFT) }}</i>@if ($title)<b>{{ $title }}</b>@endif @if ($date)<i>{{ $date }}</i>@endif</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <x-pager :paginator="$items" />
            @endif
        </div>
    </section>

    {{-- ============ Diğer albümler ============ --}}
    @if ($others->isNotEmpty())
        <section class="ab-others">
            <div class="wrap">
                <header class="ar-head fade"><h2>{{ emphasis(__('site.archive_page.others')) }}</h2></header>
                <ul class="ab-others-row">
                    @foreach ($others as $o)
                        <li class="fade" style="--k: {{ $loop->index }}">
                            <a class="ab-other" href="{{ $o->url() }}">
                                <x-album-book :album="$o" :n="$o->number" size="medium" />
                                <span class="label label-gold">{{ __('site.archive_page.count', ['count' => $o->items_count]) }}</span>
                                <b>{{ $o->t('title') }}</b>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <div class="ar-back fade">
        <a class="btn" href="{{ lroute('archive.index') }}">{{ __('site.archive_page.back') }} <x-arrow /></a>
    </div>
</div>
@endsection
