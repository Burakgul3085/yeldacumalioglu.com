@php $items = collect($data['items'] ?? []); @endphp
@if ($items->isNotEmpty())
    <section class="section stats-sec" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="colophon cx fade" style="--cols: {{ min(4, $items->count()) }}">
                <span class="cx-glow" aria-hidden="true"></span>
                @foreach ($items as $item)
                    @php
                        $value = (float) ($item['value'] ?? 0);
                        $plain = $item['plain'] ?? false;
                        $suffix = trim((string) ($item['suffix'] ?? ''));
                        $label = tr($item['label'] ?? null);
                    @endphp
                    <div class="cx-cell" style="--i: {{ $loop->index }}">
                        <span class="cx-frame" aria-hidden="true"></span>
                        <div class="cx-head">
                            <span class="cx-no">{{ roman($loop->iteration, true) }}.</span>
                            @if (filled($label))
                                <span class="cx-label">{{ $label }}</span>
                            @endif
                        </div>
                        <strong class="cx-value">
                            <span class="cx-num" data-odo>{{ $plain ? $value : number_format($value, 0, ',', '.') }}</span>@if ($item['plus'] ?? false)<span class="cx-plus">+</span>@endif @if ($suffix !== '')<span class="cx-unit">{{ $suffix }}</span>@endif
                        </strong>
                        <span class="cx-rule" aria-hidden="true"></span>
                        <p>{{ tr($item['text'] ?? null) }}</p>
                    </div>
                @endforeach
            </div>
            @if (filled($note = tr($data['note'] ?? null)))
                <p class="cx-note fade"><i aria-hidden="true"></i><em aria-hidden="true">✦</em><span>{{ $note }}</span><em aria-hidden="true">✦</em><i aria-hidden="true"></i></p>
            @endif
        </div>
    </section>
@endif
