<section class="section" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="wrap-narrow fade" style="text-align:center">
        @if ($h = tr($data['heading'] ?? null))
            <h2 class="serif" style="font-weight:300;font-size:clamp(40px,5vw,72px);line-height:1">{{ emphasis($h) }}</h2>
        @endif
        @if ($t = tr($data['text'] ?? null))
            <p class="serif" style="font-size:23px;font-style:italic;color:var(--ink-soft);margin-top:24px">{{ $t }}</p>
        @endif
        @if (filled($label = tr($data['button'] ?? null)) && filled($data['url'] ?? null))
            <a href="{{ $data['url'] }}" class="btn">{{ $label }} <x-arrow /></a>
        @endif
    </div>
</section>
