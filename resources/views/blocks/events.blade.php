@php
    $limit = (int) ($data['limit'] ?? 3) ?: 3;
    $events = \App\Models\Event::published()->upcoming()->limit($limit)->get();
    if ($events->isEmpty()) {
        $events = \App\Models\Event::published()->past()->limit($limit)->get();
    }
@endphp
@if ($events->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="fade" style="border-top:1px solid var(--ink)">
                @foreach ($events as $e)
                    @include('partials.event-row', ['e' => $e])
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('events.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
