@if (filled($body = tr($data['body'] ?? null)) || filled(tr($data['heading'] ?? null)))
    <section class="section" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="{{ ($data['width'] ?? 'narrow') === 'wide' ? 'wrap' : 'wrap-narrow' }}">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            @if ($body)
                <div @class(['prose', 'fade', 'dropcap' => $data['dropcap'] ?? false])>{{ safe_html($body) }}</div>
            @endif
        </div>
    </section>
@endif
