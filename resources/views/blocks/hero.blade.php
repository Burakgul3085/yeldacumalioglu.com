@php
    $quote = ! empty($data['quote_id']) ? \App\Models\Quote::find($data['quote_id']) : null;
    $roles = collect(explode(',', (string) tr($data['roles'] ?? null)))->map(fn ($r) => trim($r))->filter();
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');

    // Mühür yazısı: halkanın tamamına eşit aralıkla yayılır; sonunda ayraç yoksa eklenir
    $stamp = trim((string) (tr($data['stamp'] ?? null) ?: 'KİTAPLA BÜYÜYEN BİR HAYAT · 2006 ·'));
    if (! str_ends_with($stamp, '·')) {
        $stamp .= ' ·';
    }

    // Portreler: panelden yüklenen sırayla (fotoğraf + isteğe bağlı açıklama / yıl).
    // Eski alanlar ("portraits", "portrait") ve genel ayardaki portre yedek olarak okunur.
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $items = collect($data['photos'] ?? [])->values()->map(fn ($p) => [
        'path' => is_array($p['image'] ?? null) ? collect($p['image'])->first() : ($p['image'] ?? null),
        'caption' => trim((string) tr($p['caption'] ?? null)),
        'year' => trim((string) ($p['year'] ?? '')),
    ]);
    if ($items->isEmpty()) {
        $legacy = collect($data['portraits'] ?? [])->push($data['portrait'] ?? null)->filter();
        if ($legacy->isEmpty() && filled(setting('media.portrait'))) {
            $legacy = collect([setting('media.portrait')]);
        }
        $items = $legacy->map(fn ($p) => ['path' => $p, 'caption' => '', 'year' => '']);
    }
    $slides = $items->filter(fn ($it) => filled($it['path']))->unique('path')->map(function ($it) use ($disk) {
        if (! $disk->exists($it['path'])) {
            return null;
        }
        $size = @getimagesize($disk->path($it['path']));
        [$w, $h] = $size ? [$size[0], $size[1]] : [1200, 1500];

        return $it + ['url' => $disk->url($it['path']), 'w' => max(1, $w), 'h' => max(1, $h)];
    })->filter()->values();
    $interval = max(3, min(15, (int) ($data['interval'] ?? 5)));
    $many = $slides->count() > 1;
    // en dikey fotoğrafın oranı: dar ekranda sahne yüksekliği buna göre ayarlanır (boşluk kalmaz)
    $rmin = $slides->isEmpty() ? 0.8 : round($slides->min(fn ($s) => $s['w'] / $s['h']), 5);
@endphp
<div class="wrap" @if ($anchor) id="{{ $anchor }}" @endif>
    <section class="hero hx">
        <div class="folio hx-folio">
            <span class="label">{{ tr($data['eyebrow_left'] ?? null) }}</span>
            <i class="hx-folio-rule" aria-hidden="true"></i>
            <span class="label">{{ tr($data['eyebrow_right'] ?? null) }}</span>
        </div>

        <div class="hx-text">
            <h1 class="typeset">
                <span class="l1" data-line>{{ tr($data['line_1'] ?? null) }}</span>
                @if (filled(tr($data['line_2'] ?? null)))
                    <span class="l2" data-line>{{ tr($data['line_2'] ?? null) }}</span>
                @endif
            </h1>
            @if ($roles->isNotEmpty())
                <div class="roles fade">
                    @foreach ($roles as $role)
                        <span class="label">{{ $role }}</span>
                        @if (! $loop->last) <i class="dot" aria-hidden="true"></i> @endif
                    @endforeach
                </div>
            @endif
            @if ($quote)
                <figure class="hero-quote fade">
                    <p>“{{ str_replace('*', '', (string) $quote->t('text')) }}”</p>
                    @if ($quote->citation()) <cite class="label">{{ $quote->citation() }}</cite> @endif
                </figure>
            @endif
        </div>

        <div @class(['hx-gallery', 'is-many' => $many, 'is-empty' => $slides->isEmpty()])
             data-gallery data-interval="{{ $interval }}" style="--dur: {{ $interval }}s; --rmin: {{ $rmin }}"
             @if ($many) role="region" aria-roledescription="carousel" aria-label="{{ __('site.hero_gallery') }}" @endif>
            <div class="hx-stage">
                @forelse ($slides as $i => $s)
                    <figure @class(['hx-slide', 'on' => $i === 0]) style="--r: {{ round($s['w'] / $s['h'], 5) }}; --nw: {{ $s['w'] }}px"
                            @if ($many) role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}" @endif
                            @if ($i > 0) aria-hidden="true" @endif>
                        <span class="hx-piece">
                            @if ($many) <span class="hx-num" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span> @endif
                            <span class="hx-print">
                                <span class="hx-fig">
                                    <img src="{{ $s['url'] }}" width="{{ $s['w'] }}" height="{{ $s['h'] }}"
                                         alt="{{ $s['caption'] ?: ($i === 0 ? $siteName : $siteName.' — '.($i + 1)) }}"
                                         @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                                </span>
                                <span class="hx-cap">
                                    <span class="hx-cap-t">{{ $s['caption'] }}@if ($s['caption'] && $s['year'])<i aria-hidden="true">·</i>@endif{{ $s['year'] }}</span>
                                    <span class="hx-sign">{{ $siteName }}</span>
                                </span>
                            </span>
                        </span>
                    </figure>
                @empty
                    <figure class="hx-slide on" style="--r: .8; --nw: 640px">
                        <span class="hx-piece">
                            <span class="hx-print">
                                <span class="hx-fig hx-ph">
                                    <x-monogram :text="setting('general.monogram', 'YC')" class="hx-ph-mark" />
                                    <span class="label">{{ $siteName }}</span>
                                </span>
                                <span class="hx-cap" aria-hidden="true"><span class="hx-cap-t"></span><span class="hx-sign">{{ $siteName }}</span></span>
                            </span>
                        </span>
                    </figure>
                @endforelse

                <span class="hx-frame" aria-hidden="true"></span>
                <div class="hx-stamp" aria-hidden="true">
                    <svg viewBox="0 0 100 100"><defs><path id="hx-stamp-c" d="M50 50 m-37 0 a37 37 0 1 1 74 0 a37 37 0 1 1 -74 0"/></defs>
                        <text font-family="Inter Variable, Inter, sans-serif" font-size="7.6" font-weight="500" fill="currentColor"><textPath href="#hx-stamp-c" textLength="230" lengthAdjust="spacing">{{ $stamp }}&#160;</textPath></text></svg>
                    <b>{{ $data['stamp_letters'] ?? 'yc' }}</b>
                </div>

                @if ($many)
                    <div class="hx-nav">
                        <span class="hx-count"><b data-cur>01</b><i></i><span>{{ str_pad($slides->count(), 2, '0', STR_PAD_LEFT) }}</span></span>
                        <span class="hx-bar" aria-hidden="true"><i data-bar></i></span>
                        <span class="hx-steps">
                            <button type="button" data-step="-1" aria-label="{{ __('site.hero_prev') }}"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M7.5 2.5 4 6l3.5 3.5" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
                            <button type="button" data-step="1" aria-label="{{ __('site.hero_next') }}"><svg viewBox="0 0 12 12" aria-hidden="true"><path d="M4.5 2.5 8 6l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <div class="scroll-cue" aria-hidden="true"><i></i><span class="label">{{ __('site.scroll') }}</span></div>
    </section>
</div>
