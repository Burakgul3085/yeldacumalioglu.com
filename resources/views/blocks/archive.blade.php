@php
    $items = \App\Models\ArchiveItem::onSite()->with('media')
        ->orderByDesc('is_featured')->orderByDesc('date')->limit((int) ($data['limit'] ?? 3) ?: 3)->get();
    $first = $items->first();
    $rest = $items->slice(1)->values();
    $mono = setting('general.monogram', 'YC');
    $print = function (\App\Models\ArchiveItem $item, int $k) {
        return [
            'item' => $item,
            'k' => $k,
            'src' => $item->previewUrl('medium'),
            'url' => lroute('archive.show', ['item' => $item->slug]),
            'meta' => collect([$item->typeLabel(), $item->dateLabel()])->filter()->join(' · '),
            'title' => trim((string) $item->t('title')),
        ];
    };
@endphp
@if ($items->isNotEmpty())
    {{-- Ana sayfa: arşivden sayfalar — açık bir fotoğraf albümü; fotoğraflar kendi oranında, kırpılmadan, belli bir çerçeveye sığar --}}
    <section class="section tight ha" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />

            <div @class(['ha-book', 'fade', 'is-single' => $rest->isEmpty()])>
                <span class="ha-ribbon" aria-hidden="true"></span>
                <div class="ha-page ha-left">
                    @include('blocks.partials.archive-print', $print($first, 0) + ['big' => true])
                    <span class="ha-folio" aria-hidden="true">— i —</span>
                </div>
                @if ($rest->isNotEmpty())
                    <div class="ha-page ha-right">
                        <span class="ha-mono" aria-hidden="true">{{ $mono }}</span>
                        <div class="ha-set" data-n="{{ $rest->count() }}">
                            @foreach ($rest as $item)
                                @include('blocks.partials.archive-print', $print($item, $loop->iteration) + ['big' => false])
                            @endforeach
                        </div>
                        <span class="ha-folio" aria-hidden="true">— ii —</span>
                    </div>
                @endif
            </div>

            @if (filled($label = tr($data['button'] ?? null)))
                <div class="ha-foot fade">
                    <span class="ha-foot-line" aria-hidden="true"></span>
                    <a href="{{ lroute('archive.index') }}" class="btn">{{ $label }} <x-arrow /></a>
                    <span class="ha-foot-line" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    </section>
@endif
