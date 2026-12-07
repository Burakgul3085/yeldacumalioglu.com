@props(['month', 'marks' => []])
{{-- Ay takvimi: etkinlik günleri elle çizilmiş gibi yaldız bir halkayla işaretlenir, bugün küçük bir noktayla. $marks: [gün => başlık] --}}
@php
    $first = $month->copy()->startOfMonth();
    $offset = $first->dayOfWeekIso - 1;
    $count = $first->daysInMonth;
    $today = now();
    $isThisMonth = $today->isSameMonth($first);
    $wd = explode(',', __('site.ev_weekdays'));
@endphp
<div {{ $attributes->class(['ecal', 'fade']) }}>
    <header class="ecal-head">
        <span class="ecal-m">{{ $first->translatedFormat('F') }}</span>
        <span class="ecal-y">{{ $first->format('Y') }}</span>
    </header>
    <ol class="ecal-wd" aria-hidden="true">
        @foreach ($wd as $w)<li>{{ $w }}</li>@endforeach
    </ol>
    <ol class="ecal-days">
        @for ($i = 0; $i < $offset; $i++)<li class="is-blank" aria-hidden="true"></li>@endfor
        @for ($d = 1; $d <= $count; $d++)
            @php
                $mark = $marks[$d] ?? null;
                $isToday = $isThisMonth && $today->day === $d;
                $isGone = $first->copy()->day($d)->endOfDay()->lt($today);
            @endphp
            <li @class(['is-mark' => $mark, 'is-today' => $isToday, 'is-gone' => $isGone]) @if ($mark) title="{{ $mark }}" @endif>
                <span>{{ $d }}</span>
                @if ($mark)
                    <svg class="ecal-ring" viewBox="0 0 40 40" aria-hidden="true"><path pathLength="1" d="M21 4.5c9.5.4 15.6 7.6 14.8 16.2-.8 8.9-8.6 15-17.2 14.4C9.8 34.5 3.6 27.8 4.3 19.4 5 11.6 11.3 5.6 19.6 5.2c3-.2 6.3.6 9 2.1"/></svg>
                @endif
            </li>
        @endfor
    </ol>
    <footer class="ecal-legend" aria-hidden="true">
        <span><i class="ecal-key-mark"></i>{{ __('site.ev_legend_event') }}</span>
        @if ($isThisMonth)<span><i class="ecal-key-today"></i>{{ __('site.ev_legend_today') }}</span>@endif
    </footer>
</div>
