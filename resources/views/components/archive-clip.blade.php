@props(['item', 'token' => null, 'tape' => true])
@php
    $thumb = $item->previewUrl('medium');
    $url = route(app()->getLocale().'.archive.show', array_filter(['item' => $item->slug, 'k' => $token]));
@endphp
<a href="{{ $url }}" {{ $attributes->class(['clip', 'fade']) }}>
    @if ($tape) <i class="tape" aria-hidden="true"></i> @endif
    <div class="ph">
        @if ($thumb)
            @php $r = $item->ratio(); @endphp
            <img src="{{ $thumb }}" alt="{{ $item->t('title') }}" width="{{ (int) round(1000 * $r) }}" height="1000" loading="lazy" decoding="async">
        @else
            <x-archive-face :item="$item" class="clip-face" />
        @endif
    </div>
    <span class="label">{{ collect([$item->typeLabel(), $item->dateLabel()])->filter()->join(' · ') }}</span>
    <p>{{ $item->t('title') }}</p>
</a>
