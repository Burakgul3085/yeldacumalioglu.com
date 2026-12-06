@props(['item', 'size' => 'medium'])
{{--
    Arşiv öğesinin "yüzü": görsel varsa paspartulu baskı, yoksa türüne göre
    tipografik bir nesne (gazete kupürü, zarf, belge, makara, film, madalya).
--}}
@php
    $img = $item->previewUrl($size);
    $title = (string) $item->t('title');
    $year = $item->date && $item->date_precision !== 'unknown' ? ($item->date_precision === 'decade' ? $item->dateLabel() : $item->date->year) : null;
    $kind = $img ? 'img' : match ($item->type) {
        'clipping' => 'clip', 'letter' => 'letter', 'audio' => 'audio', 'video' => 'video', 'award' => 'award', 'photo' => 'photo', default => 'doc',
    };
    $short = \Illuminate\Support\Str::limit($title, 70);
@endphp
<span {{ $attributes->class(['af', 'af-'.$kind]) }} aria-hidden="true">
    @switch($kind)
        @case('img')
            <img src="{{ $img }}" alt="" loading="lazy" decoding="async">
            @break

        @case('clip')
            <span class="af-paper">
                <span class="af-clip-head"><i>{{ $item->dateLabel() }}</i><b>{{ $item->source ?: __('site.archive_page.press') }}</b></span>
                <span class="af-clip-title">{{ $short }}</span>
                <span class="af-clip-cols"><span><b class="af-drop">{{ mb_substr($title, 0, 1) }}</b></span><span></span></span>
            </span>
            @break

        @case('letter')
            <span class="af-env">
                <span class="af-stamp"><i>{{ $year ?: '✦' }}</i></span>
                <span class="af-post"></span>
                <span class="af-addr">{{ $short }}</span>
                <span class="af-seal">{{ setting('general.monogram', 'YC') }}</span>
            </span>
            @break

        @case('audio')
            <span class="af-deck">
                <svg viewBox="0 0 200 90" fill="none" stroke="currentColor">
                    @foreach ([50, 150] as $cx)
                        <circle cx="{{ $cx }}" cy="42" r="34" stroke-width="1.2"/><circle cx="{{ $cx }}" cy="42" r="21" stroke-width=".7" stroke-dasharray="2 3"/>
                        <circle cx="{{ $cx }}" cy="42" r="6" stroke-width="1.2"/>
                        @foreach ([0, 120, 240] as $a)<path d="M{{ $cx }} 36V18" stroke-width="1" transform="rotate({{ $a }} {{ $cx }} 42)"/>@endforeach
                    @endforeach
                    <path d="M50 76h100" stroke-width="1.2"/>
                </svg>
                <span class="af-cap">{{ $short }}</span>
            </span>
            @break

        @case('video')
            <span class="af-film">
                <span class="af-frame"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l10.5-6.5z"/></svg></span>
                <span class="af-cap">{{ $short }}</span>
            </span>
            @break

        @case('award')
            <span class="af-medal">
                <svg viewBox="0 0 80 100" fill="none" stroke="currentColor">
                    <path d="M26 4l-8 34M54 4l8 34" stroke-width="7" stroke-opacity=".35"/>
                    <circle cx="40" cy="62" r="30" stroke-width="1.4"/><circle cx="40" cy="62" r="23" stroke-width=".8" stroke-dasharray="1.5 2.5"/>
                    <path d="m40 47 4.4 9 9.9 1.4-7.2 7 1.7 9.8L40 69.6l-8.8 4.6 1.7-9.8-7.2-7 9.9-1.4z" stroke-width="1.1"/>
                </svg>
                <span class="af-cap">{{ $short }}</span>
            </span>
            @break

        @case('photo')
            <span class="af-print">
                <span class="af-negative"><x-archive-icon type="photo" /></span>
                <span class="af-cap">{{ $short }}</span>
            </span>
            @break

        @default
            <span class="af-sheet">
                <span class="af-sheet-head"><b>{{ $item->typeLabel() }}</b><i>No. {{ $item->accession() }}</i></span>
                <span class="af-sheet-title">{{ $short }}</span>
                <span class="af-sheet-lines"></span>
                <span class="af-round">{{ $year ?: '✦' }}</span>
            </span>
    @endswitch
</span>
