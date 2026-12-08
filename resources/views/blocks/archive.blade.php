@php
    $items = \App\Models\ArchiveItem::onSite()->with('media')
        ->orderByDesc('is_featured')->orderByDesc('date')->limit((int) ($data['limit'] ?? 3) ?: 3)->get();
    $label = tr($data['button'] ?? null);
    $mono = setting('general.monogram', 'YC');
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');

    // Kitabın sayfaları: solda açılış sayfası, her fotoğrafa bir sayfa, sağda kapanış sayfası.
    // Çevrilen her yaprağın iki yüzü vardır; fotoğraf sayısı tekse araya bir süs sayfası girer.
    $faces = $items->map(fn ($i) => ['kind' => 'photo', 'item' => $i])->all();
    if (count($faces) % 2) {
        $faces[] = ['kind' => 'note'];
    }
    $leaves = array_chunk($faces, 2);
    $span = \App\Models\ArchiveCollection::spanOf($items->pluck('date'));
    $total = count($faces) + 2;
@endphp
@if ($items->isNotEmpty())
    {{-- Ana sayfa: arşivden sayfalar — masaya açılmış gerçek bir kitap; sayfalar sürüklenerek ya da tıklanarak çevrilir.
         Fotoğraflar kendi oranında, kırpılmadan, sayfanın içine sığar. --}}
    <section class="section tight ha" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />

            <div class="hb fade" data-book data-spreads="{{ count($leaves) + 1 }}">
                <div class="hb-pages" data-book-pages>
                    {{-- çevrilen yaprağın alttaki sayfaya düşen gölgesi --}}
                    <i class="hb-cast" aria-hidden="true"></i>
                    {{-- sol: açılış sayfası --}}
                    <div class="hb-page hb-left hb-static">
                        @include('blocks.partials.book-page', ['p' => ['kind' => 'title'], 'num' => 1, 'side' => 'left'])
                    </div>

                    {{-- çevrilen yapraklar: önü sağ sayfa, arkası bir sonraki açılımın sol sayfası --}}
                    @foreach ($leaves as $i => $leaf)
                        <div class="hb-leaf" data-leaf style="--i: {{ $i }}">
                            <div class="hb-page hb-right hb-front">
                                @include('blocks.partials.book-page', ['p' => $leaf[0], 'num' => $i * 2 + 2, 'side' => 'right'])
                            </div>
                            <div class="hb-page hb-left hb-back">
                                @include('blocks.partials.book-page', ['p' => $leaf[1], 'num' => $i * 2 + 3, 'side' => 'left'])
                            </div>
                        </div>
                    @endforeach

                    {{-- sağ: kapanış sayfası (bütün yapraklar çevrilince görünür) --}}
                    <div class="hb-page hb-right hb-static hb-end">
                        @include('blocks.partials.book-page', ['p' => ['kind' => 'end'], 'num' => $total, 'side' => 'right'])
                    </div>
                </div>
            </div>

            <div class="hb-ctrl fade">
                <button type="button" class="hb-btn" data-book-prev aria-label="{{ __('site.archive_page.prev') }}"><span aria-hidden="true">←</span></button>
                <span class="hb-count" data-book-count aria-live="polite">1 / {{ count($leaves) + 1 }}</span>
                <button type="button" class="hb-btn" data-book-next aria-label="{{ __('site.archive_page.next') }}"><span aria-hidden="true">→</span></button>
            </div>
            <p class="hb-hint fade"><span class="hb-hint-mouse">{{ __('site.archive_page.book_hint') }}</span><span class="hb-hint-touch">{{ __('site.archive_page.book_hint_touch') }}</span></p>

            @if (filled($label))
                <div class="ha-foot fade">
                    <span class="ha-foot-line" aria-hidden="true"></span>
                    <a href="{{ lroute('archive.index') }}" class="btn">{{ $label }} <x-arrow /></a>
                    <span class="ha-foot-line" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    </section>
@endif
