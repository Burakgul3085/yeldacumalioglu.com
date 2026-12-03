@php
    $quote = ! empty($data['quote_id']) ? \App\Models\Quote::find($data['quote_id']) : null;
    $roles = collect(explode(',', (string) tr($data['roles'] ?? null)))->map(fn ($r) => trim($r))->filter();
    $portrait = storage_url($data['portrait'] ?? null) ?: storage_url(setting('media.portrait'));
    $stamp = tr($data['stamp'] ?? null) ?: 'KİTAPLA BÜYÜYEN BİR HAYAT · 2006 ·';
@endphp
<div class="wrap" @if ($anchor) id="{{ $anchor }}" @endif>
    <section class="hero">
        <div class="folio">
            <span class="label">{{ tr($data['eyebrow_left'] ?? null) }}</span>
            <span class="label">{{ tr($data['eyebrow_right'] ?? null) }}</span>
        </div>
        <div>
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
        <div class="portrait fade">
            <div class="border" aria-hidden="true"></div>
            <div class="frame">
                @if ($portrait)
                    <img src="{{ $portrait }}" alt="{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}" fetchpriority="high">
                @else
                    <span class="ph">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</span>
                @endif
            </div>
            <div class="stamp" aria-hidden="true">
                <svg viewBox="0 0 100 100"><defs><path id="stamp-c" d="M50 50 m-38 0 a38 38 0 1 1 76 0 a38 38 0 1 1 -76 0"/></defs>
                    <text font-family="Inter Variable, Inter, sans-serif" font-size="8.2" letter-spacing="3.1" fill="currentColor"><textPath href="#stamp-c">{{ $stamp }}</textPath></text></svg>
                <b>{{ $data['stamp_letters'] ?? 'yc' }}</b>
            </div>
        </div>
        <div class="scroll-cue" aria-hidden="true"><i></i><span class="label">{{ __('site.scroll') }}</span></div>
    </section>
</div>
