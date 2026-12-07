@props(['event', 'size' => 'home', 'href' => null])
{{-- Etkinlik davetiyesi: solda takvim yaprağı, ortada yaldız çizgi, sağda ayrıntılar; geçmiş etkinliğe "gerçekleşti" mührü basılır --}}
@php
    $start = $event->starts_at;
    $today = now()->startOfDay();
    $days = (int) $today->diffInDays($start->copy()->startOfDay(), false);
    $time = $start->format('H:i') !== '00:00' ? $start->format('H:i') : null;
    $ends = $event->ends_at && $event->ends_at->format('H:i') !== '00:00' && $event->ends_at->isSameDay($start) ? $event->ends_at->format('H:i') : null;
    $desc = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $event->t('description'))));
    $mono = setting('general.monogram', 'YC');
    $tag = $href ? 'a' : 'article';
    $heading = $size === 'page' ? 'h1' : 'h3';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['ei', 'ei-'.$size, 'fade', 'is-past' => $days < 0, 'is-soon' => $days >= 0 && $days <= 7]) }}>
    <span class="ei-frame" aria-hidden="true"></span>
    <i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i><i class="ei-corner" aria-hidden="true"></i>
    <span class="ei-seal" aria-hidden="true"><b>{{ $mono }}</b></span>

    <span class="ei-date">
        <span class="ei-wd">{{ $start->translatedFormat('l') }}</span>
        <b class="ei-day">{{ $start->format('d') }}</b>
        <span class="ei-my">{{ $start->translatedFormat('F') }}</span>
        <span class="ei-yr">{{ $start->format('Y') }}</span>
    </span>

    <span class="ei-rule" aria-hidden="true"><i>✦</i></span>

    <span class="ei-body">
        <span class="ei-type">{{ $event->typeLabel() }}</span>
        <{{ $heading }} class="ei-title">{{ $event->t('title') }}</{{ $heading }}>
        <span class="ei-line" aria-hidden="true"></span>
        <span class="ei-meta">
            <span class="ei-m">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><rect x="1.5" y="2.5" width="13" height="12" rx="1"/><path d="M1.5 6h13M5 1v3M11 1v3"/></svg>
                <span><small>{{ __('site.ev_date') }}</small>{{ $start->translatedFormat('j F Y, l') }}@if ($event->ends_at && ! $event->ends_at->isSameDay($start)) – {{ $event->ends_at->translatedFormat('j F Y') }}@endif</span>
            </span>
            @if ($time)
                <span class="ei-m">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="8" cy="8" r="6.5"/><path d="M8 4.2V8l2.6 1.6"/></svg>
                    <span><small>{{ __('site.ev_time') }}</small>{{ $time }}@if ($ends) – {{ $ends }}@endif</span>
                </span>
            @endif
            @if ($event->venue || $event->city)
                <span class="ei-m">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M8 15s5.5-5.3 5.5-9.2A5.5 5.5 0 0 0 2.5 5.8C2.5 9.7 8 15 8 15Z"/><circle cx="8" cy="6" r="2"/></svg>
                    <span><small>{{ __('site.ev_place') }}</small>{{ collect([$event->venue, $event->city])->filter()->join(', ') }}</span>
                </span>
            @endif
        </span>
        @if ($size === 'home' && $desc !== '')
            <span class="ei-desc">{{ \Illuminate\Support\Str::limit($desc, 170) }}</span>
        @endif
        @if ($href)
            <span class="ei-go">{{ __('site.ev_details') }} <x-arrow /></span>
        @endif
    </span>

    @if ($days < 0)
        <span class="ei-stamp" aria-label="{{ __('site.ev_done') }}">
            <b>{{ __('site.ev_done') }}</b>
            <small>{{ $start->format('d.m.Y') }}</small>
        </span>
    @else
        <span class="ei-count">
            @if ($days === 0)
                <b class="is-word">{{ __('site.ev_today') }}</b>
            @elseif ($days === 1)
                <b class="is-word">{{ __('site.ev_tomorrow') }}</b>
            @else
                <b>{{ $days }}</b><small>{{ __('site.ev_days_short') }}</small>
            @endif
        </span>
    @endif
</{{ $tag }}>
