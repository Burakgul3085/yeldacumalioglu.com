@php $entries = \App\Models\TimelineEntry::active()->limit((int) ($data['limit'] ?? 5) ?: 5)->get(); @endphp
@if ($entries->isNotEmpty())
    <section class="section tight timeline-sec" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="story tl fade" style="--cols: {{ min(5, $entries->count()) }}">
                @foreach ($entries as $e)
                    @php
                        $period = $e->t('period');
                        $ghost = preg_match('/\b(1[89]\d\d|20\d\d)\b/u', (string) $period, $m) ? $m[1] : roman($loop->iteration);
                    @endphp
                    <div class="chapter" style="--i: {{ $loop->index }}">
                        <span @class(['tl-node', 'now' => $loop->last && $loop->count > 1]) aria-hidden="true"></span>
                        <span class="tl-ghost" aria-hidden="true">{{ $ghost }}</span>
                        <div class="tl-body">
                            <span class="rn">{{ roman($loop->iteration, true) }}.</span>
                            <div class="yr">{{ $period }}</div>
                            <h4>{{ $e->t('title') }}</h4>
                            <p>{{ $e->t('body') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('about') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
