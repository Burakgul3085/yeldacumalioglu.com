@props(['heading' => null, 'number' => null])
@if (filled($heading))
    <div {{ $attributes->class(['sec-head', 'fade', 'no-num' => ! $number]) }}>
        @if ($number)
            <span class="num">{{ __('site.section') }} {{ roman($number) }}</span>
        @endif
        <h2>{{ emphasis($heading) }}</h2>
    </div>
@endif
