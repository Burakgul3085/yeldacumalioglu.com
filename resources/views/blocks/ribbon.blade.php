@php
    $items = ($data['source'] ?? 'imprints') === 'custom'
        ? collect($data['items'] ?? [])->map(fn ($i) => is_array($i) ? ($i['text'] ?? '') : $i)->filter()
        : \App\Models\Imprint::active()->pluck('name');
@endphp
@if ($items->isNotEmpty())
    <div class="ribbon" @if ($anchor) id="{{ $anchor }}" @endif aria-hidden="true">
        <div class="track">
            @foreach ($items as $text)
                <span>{{ $text }}</span><em>✦</em>
            @endforeach
        </div>
    </div>
@endif
