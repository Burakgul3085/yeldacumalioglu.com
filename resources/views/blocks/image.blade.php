@if (! empty($data['image']))
    @php $width = $data['width'] ?? 'wide'; @endphp
    <figure class="section tight fade" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="{{ $width === 'narrow' ? 'wrap-narrow' : ($width === 'full' ? '' : 'wrap') }}">
            <img src="{{ storage_url($data['image']) }}" alt="{{ tr($data['alt'] ?? null) }}" loading="lazy" style="width:100%">
            @if ($cap = tr($data['caption'] ?? null))
                <figcaption class="label" style="margin-top:14px;padding:0 var(--gutter)">{{ $cap }}</figcaption>
            @endif
        </div>
    </figure>
@endif
