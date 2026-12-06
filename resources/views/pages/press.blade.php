@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $total = (int) $counts->sum();
    $span = $years->isNotEmpty() ? ($years->min() === $years->max() ? $years->min() : $years->min().'–'.$years->max()) : null;
    $groups = $rest->groupBy(fn ($p) => $p->published_on?->year ?? '—');
    $types = \App\Models\PressItem::TYPES;
    $typeLabel = fn ($k) => app()->getLocale() === 'en' ? (\App\Models\PressItem::TYPES_EN[$k] ?? $k) : ($types[$k] ?? $k);
@endphp

@section('content')
<div class="prp">

    {{-- ============ Künye başlığı: gazete ön sayfası gibi ============ --}}
    <section class="pr-mast">
        <div class="wrap">
            <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.press') }}</span></div>

            <div class="pr-paper fade">
                <div class="pr-plate">
                    <span>{{ __('site.press_page.edition') }}</span>
                    <span class="pr-plate-mid">{{ __('site.press_page.issue', ['no' => $total]) }}</span>
                    <span>{{ now()->translatedFormat('j F Y') }}</span>
                </div>

                {{-- gazete başlığı: ortada isim, iki yanda "kulak" kutuları --}}
                <div @class(['pr-nameplate', 'has-ears' => $total])>
                    @if ($total)
                        <div class="pr-ear pr-ear-l">
                            <span class="label">{{ __('site.press_page.items') }}</span>
                            <b>{{ $total }}</b>
                            @if ($outlets->isNotEmpty())<i>{{ __('site.press_page.ear_outlets', ['count' => $outlets->count()]) }}</i>@endif
                        </div>
                    @endif
                    <h1>{{ emphasis(__('site.press_page.title')) }}</h1>
                    @if ($total)
                        <div class="pr-ear pr-ear-r">
                            <span class="label">{{ __('site.press_page.span') }}</span>
                            <b>{{ $span ?? '—' }}</b>
                            @if ($years->isNotEmpty())<i>{{ __('site.press_page.ear_years', ['count' => $years->max() - $years->min() + 1]) }}</i>@endif
                        </div>
                    @endif
                </div>

                <p class="pr-lede"><span>{{ __('site.press_page.lede') }}</span></p>

                @if ($outlets->isNotEmpty())
                    <div class="pr-band">
                        <span class="pr-band-label">{{ __('site.press_page.featured') }}</span>
                        <ul class="pr-index" aria-label="{{ __('site.press_page.outlets') }}">
                            @foreach ($outlets as $o)
                                <li style="--k: {{ $loop->index }}">{{ $o }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Manşet: büyük başlık ve yanında gazete kupürü ============ --}}
    @if ($lead)
        @php
            $lq = trim((string) $lead->t('quote'));
            $lx = trim(strip_tags((string) $lead->t('excerpt')));
            $clip = $lead->getFirstMediaUrl('clipping') ?: $lead->archiveItem?->previewUrl('large');
            $ldate = $lead->published_on?->translatedFormat('j F Y');
        @endphp
        <section class="pr-lead">
            <div class="wrap pr-lead-grid">
                <article class="pr-lead-text">
                    <span class="pr-kicker fade">{{ __('site.press_page.lead') }} <b>·</b> {{ $lead->typeLabel() }}</span>
                    <p class="pr-outlet fade">{{ $lead->outlet }}@if ($ldate)<i>{{ $ldate }}</i>@endif</p>
                    <h2 class="fade">
                        @if ($lead->url)<a href="{{ $lead->url }}" target="_blank" rel="noopener">{{ $lead->t('title') }}</a>@else{{ $lead->t('title') }}@endif
                    </h2>
                    @if ($lq !== '')
                        <blockquote class="pr-pull fade"><span aria-hidden="true">“</span>{{ $lq }}</blockquote>
                    @elseif ($lx !== '')
                        <p class="pr-excerpt fade">{{ \Illuminate\Support\Str::limit($lx, 320) }}</p>
                    @endif
                    <div class="pr-lead-foot fade">
                        @if ($lead->author)<span class="pr-by"><span class="label">{{ __('site.press_page.by') }}</span>{{ $lead->author }}</span>@endif
                        @if ($lead->url)
                            <a class="btn-solid" href="{{ $lead->url }}" target="_blank" rel="noopener">{{ __('site.press_page.read') }}
                                <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10 10 2M4 2h6v6"/></svg></a>
                        @else
                            <span class="label">{{ __('site.press_page.print') }}</span>
                        @endif
                        @if ($lead->archiveItem && ($lead->archiveItem->visibility === 'public' || auth()->check()))
                            <a class="pr-to-arch" href="{{ lroute('archive.show', $lead->archiveItem->slug) }}">{{ __('site.press_page.in_archive') }} <i>No. {{ $lead->archiveItem->accession() }}</i></a>
                        @endif
                    </div>
                </article>

                {{-- kupür: görsel yüklüyse o, yoksa tipografik gazete kesiği --}}
                <figure class="pr-clip fade" aria-hidden="true">
                    <span class="pr-tape pr-tape-a"></span><span class="pr-tape pr-tape-b"></span>
                    <span class="pr-cut">
                        @if ($clip)
                            <img src="{{ $clip }}" alt="" loading="lazy" decoding="async">
                        @else
                            <span class="pr-cut-head">
                                <span class="pr-cut-meta"><i>{{ $ldate }}</i><i>{{ $lead->typeLabel() }}</i></span>
                                <b>{{ $lead->outlet }}</b>
                            </span>
                            <span class="pr-cut-title">{{ $lead->t('title') }}</span>
                            <span class="pr-cut-cols">
                                <span class="pr-cut-col"><span class="pr-cut-drop">{{ mb_substr((string) $lead->t('title'), 0, 1) }}</span></span>
                                <span class="pr-cut-col">
                                    @if ($lq !== '')<span class="pr-cut-q">“{{ \Illuminate\Support\Str::limit($lq, 90) }}”</span>@endif
                                </span>
                            </span>
                            @if ($lead->author)<span class="pr-cut-by">{{ $lead->author }}</span>@endif
                        @endif
                    </span>
                </figure>
            </div>
        </section>
    @endif

    {{-- ============ Arşiv: yıllara göre kupürler, türe göre süzgeç ============ --}}
    @if ($rest->isNotEmpty() || $counts->count() > 1 || ! $lead)
        <section class="pr-arch" id="arsiv">
            <div class="wrap">
                <header class="pr-head">
                    <div class="fade">
                        <span class="label label-gold">{{ __('site.press_page.archive_label') }}</span>
                        <h2>{{ emphasis(__('site.press_page.archive_title')) }}</h2>
                    </div>
                    @if ($counts->count() > 1)
                        <nav class="pr-filter fade" aria-label="{{ __('site.press_page.filter') }}">
                            <a href="{{ lroute('press.index') }}#arsiv" @class(['is-on' => ! $type])>{{ __('site.press_page.all') }}<sup>{{ $total }}</sup></a>
                            @foreach ($counts as $k => $n)
                                <a href="{{ lroute('press.index') }}?tur={{ $k }}#arsiv" @class(['is-on' => $type === $k])>{{ $typeLabel($k) }}<sup>{{ $n }}</sup></a>
                            @endforeach
                        </nav>
                    @endif
                </header>

                @forelse ($groups as $year => $list)
                    <div class="pr-year">
                        <span class="pr-year-no fade" aria-hidden="true">{{ $year }}</span>
                        <ol class="pr-list">
                            @foreach ($list as $p)
                                @php $tag = $p->url ? 'a' : 'div'; $q = trim((string) $p->t('quote')); @endphp
                                <li class="fade" style="--k: {{ $loop->index }}">
                                    <{{ $tag }} class="pr-item" @if ($p->url) href="{{ $p->url }}" target="_blank" rel="noopener" @endif>
                                        <span class="pr-item-src">
                                            <b>{{ $p->outlet }}</b>
                                            <i>{{ $p->published_on?->translatedFormat('j F Y') }}</i>
                                        </span>
                                        <span class="pr-item-main">
                                            <span class="label label-gold">{{ $p->typeLabel() }}</span>
                                            <span class="pr-item-title">{{ $p->t('title') }}</span>
                                            @if ($q !== '')<span class="pr-item-q">“{{ $q }}”</span>@endif
                                        </span>
                                        <span class="pr-item-side">
                                            @if ($p->author)<span class="label">{{ $p->author }}</span>@endif
                                            @if ($p->url)<span class="pr-item-go"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10 10 2M4 2h6v6"/></svg></span>@endif
                                        </span>
                                    </{{ $tag }}>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @empty
                    @unless ($lead)
                        <p class="pr-empty fade">{{ __('site.empty') }}</p>
                    @endunless
                @endforelse
                <x-pager :paginator="$items" />
            </div>
        </section>
    @endif

    {{-- ============ Basın için: basın kiti ve iletişim (altbilgiye bitişik) ============ --}}
    <section class="pr-kit">
        <div class="wrap pr-kit-grid fade">
            <div>
                <span class="label label-gold">{{ __('site.press_page.kit_label') }}</span>
                <h2>{{ emphasis(__('site.press_page.kit_title')) }}</h2>
                <p>{{ __('site.press_page.kit_text') }}</p>
            </div>
            <div class="pr-kit-actions">
                <a class="btn-solid" href="{{ lroute('contact') }}">{{ __('site.press_page.contact') }} <x-arrow /></a>
                <a class="btn" href="{{ lroute('about') }}#kisaca">{{ __('site.press_page.kit_btn') }} <x-arrow /></a>
            </div>
        </div>
    </section>
</div>
@endsection
