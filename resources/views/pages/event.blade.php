@extends('layouts.site')

@php
    $start = $event->starts_at;
    $upcoming = $event->isUpcoming();
    $title = $event->t('title');
    $desc = trim((string) $event->t('description'));
    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($desc)));
    $place = collect([$event->venue, $event->city])->filter()->join(', ');
    $timed = $start->format('H:i') !== '00:00';
    $end = $event->ends_at ?: ($timed ? $start->copy()->addHours(2) : $start->copy()->addDay());
    $month = $start->copy()->startOfMonth();
    $marks = \App\Models\Event::published()->whereBetween('starts_at', [$month, $month->copy()->endOfMonth()])->get()
        ->mapWithKeys(fn ($e) => [$e->starts_at->day => $e->t('title')])->all();
    $marks[$start->day] = $title;

    // takvime ekle: Google Takvim bağlantısı ve indirilebilir .ics dosyası
    $fmt = fn ($d) => $timed ? $d->copy()->utc()->format('Ymd\THis\Z') : $d->format('Ymd');
    $google = 'https://calendar.google.com/calendar/render?'.http_build_query([
        'action' => 'TEMPLATE', 'text' => $title, 'dates' => $fmt($start).'/'.$fmt($end),
        'location' => $place, 'details' => \Illuminate\Support\Str::limit($plain, 300)."\n".url()->current(),
    ]);
    $esc = fn ($s) => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], (string) $s);
    $ics = implode("\r\n", array_filter([
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//'.parse_url(config('app.url'), PHP_URL_HOST).'//TR', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
        'UID:event-'.$event->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
        'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
        ($timed ? 'DTSTART:' : 'DTSTART;VALUE=DATE:').$fmt($start),
        ($timed ? 'DTEND:' : 'DTEND;VALUE=DATE:').$fmt($end),
        'SUMMARY:'.$esc($title),
        $place ? 'LOCATION:'.$esc($place) : null,
        $plain ? 'DESCRIPTION:'.$esc(\Illuminate\Support\Str::limit($plain, 500)) : null,
        'URL:'.url()->current(),
        'END:VEVENT', 'END:VCALENDAR',
    ]));
    $map = $place ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($place) : null;

    // galeri: fotoğraflar kendi oranında (genişlik/yükseklik dosyadan okunur)
    $photos = $event->getMedia('gallery')->filter(fn ($m) => str_starts_with((string) $m->mime_type, 'image/'))->values()->map(function ($m) {
        $w = (int) $m->getCustomProperty('width');
        $h = (int) $m->getCustomProperty('height');
        if (! $w || ! $h) {
            $path = $m->hasGeneratedConversion('medium') ? $m->getPath('medium') : $m->getPath();
            [$w, $h] = @getimagesize($path) ?: [4, 5];
        }

        return [
            'medium' => $m->hasGeneratedConversion('medium') ? $m->getUrl('medium') : $m->getUrl(),
            'large' => $m->hasGeneratedConversion('large') ? $m->getUrl('large') : $m->getUrl(),
            'ratio' => round($w / max(1, $h), 4),
            'caption' => (string) $m->getCustomProperty('caption', ''),
        ];
    });
    $rowH = $photos->count() <= 2 ? 440 : ($photos->count() <= 5 ? 340 : 280);
@endphp

@section('content')
<div class="evp">
    {{-- ============ Davetiye ve takvim ============ --}}
    <section class="evp-hero">
        <div class="wrap">
            <div class="crumb fade">
                <a class="label" href="{{ lroute('home') }}">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</a><span class="label">/</span>
                <a class="label" href="{{ lroute('events.index') }}">{{ __('site.events') }}</a><span class="label">/</span>
                <span class="label label-gold">{{ $event->typeLabel() }}</span>
            </div>

            <div class="evp-grid">
                <div class="evp-main">
                    <x-event-invite :event="$event" size="page" />
                    @if ($desc !== '' || $event->url)
                        <div class="evp-story fade">
                            <span class="ar-orn evp-orn" aria-hidden="true"><i></i>✦<i></i></span>
                            @if ($desc !== '')<div class="evp-prose">{{ safe_html($desc) }}</div>@endif
                            @if ($event->url)
                                <a href="{{ $event->url }}" class="btn" target="_blank" rel="noopener">{{ __('site.read_more') }} <x-arrow /></a>
                            @endif
                        </div>
                    @endif
                </div>

                <aside class="evp-side">
                    <x-event-calendar :month="$month" :marks="$marks" />
                    <div class="evp-acts fade">
                        @if ($upcoming)
                            <span class="label label-gold">{{ __('site.ev_add') }}</span>
                            <a class="evp-act" href="{{ $google }}" target="_blank" rel="noopener">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><rect x="1.5" y="2.5" width="13" height="12" rx="1"/><path d="M1.5 6h13M5 1v3M11 1v3M8 8.5v4M6 10.5h4"/></svg>
                                {{ __('site.ev_google') }} <span aria-hidden="true">↗</span>
                            </a>
                            <a class="evp-act" href="data:text/calendar;charset=utf-8,{{ rawurlencode($ics) }}" download="{{ $event->slug }}.ics">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M8 2v8.5M4.5 7 8 10.5 11.5 7M2.5 13.5h11"/></svg>
                                {{ __('site.ev_ics') }}
                            </a>
                        @else
                            <p class="evp-note">{{ __('site.ev_past_note') }}</p>
                        @endif
                        @if ($map)
                            <a class="evp-act" href="{{ $map }}" target="_blank" rel="noopener">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M8 15s5.5-5.3 5.5-9.2A5.5 5.5 0 0 0 2.5 5.8C2.5 9.7 8 15 8 15Z"/><circle cx="8" cy="6" r="2"/></svg>
                                {{ __('site.ev_map') }} <span aria-hidden="true">↗</span>
                            </a>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- ============ O günden kareler (kırpılmadan; tıklayınca büyük görüntüleyici) ============ --}}
    @if ($photos->isNotEmpty())
        <section class="evp-gal arp">
            <div class="wrap">
                <header class="ab-gal-head fade">
                    <i aria-hidden="true"></i>
                    <h2 class="evp-gal-h">{{ emphasis(__('site.ev_gallery')) }}</h2>
                    <i aria-hidden="true"></i>
                </header>
                <ul class="ab-gallery has-caps" style="--h: {{ $rowH }}px" data-album-gallery data-total="{{ $photos->count() }}"
                    data-l-prev="{{ __('site.archive_page.prev') }}" data-l-next="{{ __('site.archive_page.next') }}"
                    data-l-close="{{ __('site.archive_page.close') }}" data-l-details=""
                    data-l-of="{{ __('site.archive_page.of', ['n' => '{n}', 'total' => '{total}']) }}">
                    @foreach ($photos as $p)
                        <li class="ab-ph fade" style="--r: {{ $p['ratio'] }}; --k: {{ $loop->index % 6 }}">
                            <a class="ab-open" href="{{ $p['large'] }}" aria-label="{{ $p['caption'] ?: $title }}"
                               data-kind="img" data-src="{{ $p['large'] }}" data-embed="" data-title="{{ $p['caption'] }}" data-meta="{{ $title }}" data-note="" data-n="{{ $loop->iteration }}">
                                <span class="ab-frame">
                                    <img src="{{ $p['medium'] }}" alt="{{ $p['caption'] ?: $title }}" loading="lazy" decoding="async">
                                    <span class="ab-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/></svg></span>
                                </span>
                                <span class="ab-cap"><i class="ab-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</i>@if ($p['caption'])<b>{{ $p['caption'] }}</b>@endif</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============ Önceki / sonraki etkinlik ============ --}}
    @if ($prev || $next)
        <nav class="evp-pn" aria-label="{{ __('site.events') }}">
            <div class="wrap evp-pn-row">
                @foreach ([['e' => $prev, 'rel' => 'prev', 'label' => __('site.ev_prev')], ['e' => $next, 'rel' => 'next', 'label' => __('site.ev_next')]] as $s)
                    @if ($s['e'])
                        <a class="evp-pn-card evp-pn-{{ $s['rel'] }} fade" href="{{ lroute('events.show', $s['e']->slug) }}" rel="{{ $s['rel'] }}">
                            <span class="label label-gold">{{ $s['rel'] === 'prev' ? '←' : '' }} {{ $s['label'] }} {{ $s['rel'] === 'next' ? '→' : '' }}</span>
                            <span class="evp-pn-date"><b>{{ $s['e']->starts_at->format('d') }}</b>{{ $s['e']->starts_at->translatedFormat('F Y') }}</span>
                            <span class="evp-pn-title">{{ $s['e']->t('title') }}</span>
                            <span class="evp-pn-type">{{ $s['e']->typeLabel() }}</span>
                        </a>
                    @else
                        <span class="evp-pn-empty" aria-hidden="true"></span>
                    @endif
                @endforeach
            </div>
        </nav>
    @endif

    <div class="evp-back fade">
        <a class="btn" href="{{ lroute('events.index') }}">{{ __('site.ev_all') }} <x-arrow /></a>
    </div>
</div>
@endsection
