@php
    $ids = array_filter((array) ($data['quote_ids'] ?? []));
    $quotes = \App\Models\Quote::active()->when($ids, fn ($q) => $q->whereIn('id', $ids))->get();
    $payload = $quotes->map(fn ($q) => ['html' => (string) emphasis($q->t('text'), 'b'), 'cite' => $q->citation()])->values();
    $lamp = (bool) ($data['lamp'] ?? true);
    $side = ($data['lamp_side'] ?? 'left') === 'right' ? 'right' : 'left';
@endphp
@if ($quotes->isNotEmpty())
    <section @class(['section', 'big-quote', 'has-lamp' => $lamp, 'lamp-right' => $lamp && $side === 'right']) @if ($lamp) data-lamp @endif @if ($anchor) id="{{ $anchor }}" @endif>
        @if ($lamp)
            @include('partials.lamp')
        @endif
        <div class="wrap" data-quotes='@json($payload)' data-interval="{{ (int) ($data['interval'] ?? 7) }}" aria-live="polite">
            <span class="mark" aria-hidden="true">“</span>
            <blockquote>{{ emphasis($quotes->first()->t('text'), 'b') }}</blockquote>
            <cite class="label">{{ $quotes->first()->citation() }}</cite>
            <div class="qdots"></div>
        </div>
    </section>
@endif
