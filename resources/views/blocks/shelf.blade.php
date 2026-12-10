@php
    $imprints = \App\Models\Imprint::active()
        ->withCount(['books' => fn ($q) => $q->published()])
        // rafta her yayınevinden yalnızca son 3 kitap gösterilir: hepsini yüklemeye gerek yok
        ->with(['media', 'books' => fn ($q) => $q->published()->with('media')->latest('published_on')->latest('id')->limit(3)])
        ->get()
        ->each(fn ($m) => $m->books->each->setRelation('imprint', $m));
    $total = $imprints->count();
@endphp
@if ($imprints->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="shelf-wrap" data-shelf data-autoplay="{{ ($data['autoplay'] ?? true) ? 6500 : 0 }}">

                {{-- 3D raf sahnesi --}}
                <div class="shelf-scene fade" data-shelf-scene>
                    <div class="shelf-light" aria-hidden="true"></div>
                    <div class="shelf3d" role="tablist" aria-label="{{ __('site.imprints') }}" data-shelf-row>
                        @foreach ($imprints as $i => $m)
                            @php
                                $h = round(($m->spine_height ?: 130) * 2.6);
                                $w = $m->spine_width ?: 62;
                                $d = round($h * 0.6);
                                $darkCover = is_dark_color($m->color);
                                $coverLogo = $darkCover ? ($m->getFirstMediaUrl('logo_dark') ?: $m->getFirstMediaUrl('logo')) : $m->getFirstMediaUrl('logo');
                            @endphp
                            <button type="button" role="tab" id="spine-{{ $m->id }}" aria-controls="panel-{{ $m->id }}" aria-selected="false" tabindex="-1"
                                    class="book3d bind-{{ $m->binding ?: 'cloth' }} foil-{{ $m->foil ?: 'gold' }}"
                                    style="--c: {{ $m->color }}; --t: {{ $m->text_color }}; --h: {{ $h }}px; --w: {{ $w }}px; --d: {{ $d }}px; --i: {{ $i }}">
                                <span class="b3">
                                    {{-- sırt --}}
                                    <span class="b3-face b3-spine">
                                        <span class="b3-band" aria-hidden="true"></span>
                                        <small class="b3-no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</small>
                                        <span class="b3-title">{{ $m->spineLabel() }}</span>
                                        <small class="b3-mark" aria-hidden="true">✦</small>
                                    </span>
                                    {{-- ön kapak --}}
                                    <span class="b3-face b3-cover" aria-hidden="true">
                                        <span class="b3-frame">
                                            @if ($coverLogo)
                                                <img src="{{ $coverLogo }}" alt="" loading="lazy" decoding="async">
                                            @else
                                                <em>{{ $m->name }}</em>
                                            @endif
                                        </span>
                                    </span>
                                    {{-- arka kapak, sayfa bloğu, alt --}}
                                    <span class="b3-face b3-back" aria-hidden="true"></span>
                                    <span class="b3-face b3-pages" aria-hidden="true"></span>
                                    <span class="b3-face b3-top" aria-hidden="true"></span>
                                </span>
                                <span class="b3-shadow" aria-hidden="true"></span>
                                <span class="visually-hidden">{{ $m->name }}</span>
                            </button>
                        @endforeach
                        <span class="bookend" aria-hidden="true">
                            <x-monogram :text="setting('general.monogram', 'YC')" />
                        </span>
                    </div>
                    <div class="shelf-board" aria-hidden="true"><i></i></div>
                </div>

                {{-- Seçilen yayınevi --}}
                <div class="imprint-card">
                    @foreach ($imprints as $i => $m)
                        <div data-panel id="panel-{{ $m->id }}" role="tabpanel" aria-labelledby="spine-{{ $m->id }}" @if ($i) hidden @endif>
                            <span class="label label-gold">No. {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} @if ($m->t('tagline')) · {{ $m->t('tagline') }} @endif</span>
                            <h3>{{ $m->name }}</h3>
                            <div class="desc">{{ safe_html($m->t('description')) }}</div>
                            <div class="meta-row">
                                @if ($m->founded_year)
                                    <div><span class="label">{{ __('site.founded') }}</span><b>{{ $m->founded_year }}</b></div>
                                @endif
                                @if ($m->editor)
                                    <div><span class="label">{{ __('site.editor') }}</span><b>{{ $m->editor }}</b></div>
                                @endif
                                @if ($m->books_count)
                                    <div><span class="label">{{ __('site.shelf') }}</span><b><span data-count="{{ $m->books_count }}">{{ $m->books_count }}</span> {{ __('site.books_unit') }}</b></div>
                                @endif
                            </div>

                            @if ($m->books->isNotEmpty())
                                <div class="shelf-picks">
                                    <span class="label">{{ __('site.shelf_picks') }}</span>
                                    <ul>
                                        @foreach ($m->books->take(3) as $book)
                                            @php $cover = $book->imageUrl('cover', 'thumb'); @endphp
                                            <li>
                                                <a href="{{ lroute('books.show', $book->slug) }}" class="mini-book" style="--c: {{ $book->coverColor() }}" title="{{ $book->title }}">
                                                    <span class="mb-cover">
                                                        @if ($cover)
                                                            <img src="{{ $cover }}" alt="{{ $book->title }}" loading="lazy" decoding="async">
                                                        @else
                                                            <em>{{ $book->title }}</em>
                                                        @endif
                                                    </span>
                                                    <span class="mb-pages" aria-hidden="true"></span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <a href="{{ lroute('imprints.show', $m->slug) }}" class="btn">{{ tr($data['button'] ?? null) ?: __('site.visit_imprint') }} <x-arrow /></a>
                        </div>
                    @endforeach

                    <div class="shelf-nav">
                        <button type="button" data-shelf-prev aria-label="{{ __('site.prev') }}"><svg viewBox="0 0 26 10" fill="none" stroke="currentColor"><path d="M26 5H1M5 1L1 5l4 4"/></svg></button>
                        <span class="shelf-count"><b data-shelf-current>01</b> / {{ str_pad($total, 2, '0', STR_PAD_LEFT) }}</span>
                        <button type="button" data-shelf-next aria-label="{{ __('site.next') }}"><svg viewBox="0 0 26 10" fill="none" stroke="currentColor"><path d="M0 5h25M21 1l4 4-4 4"/></svg></button>
                        <span class="shelf-hint label">{{ __('site.shelf_hint') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
