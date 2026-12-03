@php $items = collect($data['items'] ?? []); @endphp
@if ($items->isNotEmpty())
    <section class="section" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="colophon fade" style="--cols: {{ min(4, $items->count()) }}">
                @foreach ($items as $item)
                    @php
                        $value = (float) ($item['value'] ?? 0);
                        $plain = $item['plain'] ?? false;
                        $suffix = filled($item['suffix'] ?? null) ? ' '.$item['suffix'] : '';
                    @endphp
                    <div>
                        <strong data-count="{{ $value }}" @if ($plain) data-plain @endif @if ($item['plus'] ?? false) data-plus @endif data-suffix="{{ $suffix }}">
                            {{ $plain ? $value : number_format($value, 0, ',', '.') }}{{ ($item['plus'] ?? false) ? '+' : '' }}{{ $suffix }}
                        </strong>
                        <p>{{ tr($item['text'] ?? null) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
