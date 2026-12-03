@php
    $items = \App\Models\PressItem::published()->orderByDesc('is_featured')->orderByDesc('published_on')->limit((int) ($data['limit'] ?? 4) ?: 4)->get();
@endphp
@if ($items->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="press-list fade">
                @foreach ($items as $p)
                    @include('partials.press-row', ['p' => $p])
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('press.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
