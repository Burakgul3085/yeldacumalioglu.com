@php
    $items = \App\Models\ArchiveItem::public()->with('media')
        ->orderByDesc('is_featured')->orderByDesc('date')->limit((int) ($data['limit'] ?? 3) ?: 3)->get();
@endphp
@if ($items->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="archive-board">
                @foreach ($items as $item)
                    <x-archive-clip :item="$item" />
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('archive.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
