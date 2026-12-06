@props(['item', 'token' => null])
@php
    $url = lroute('archive.show', array_filter(['item' => $item->slug, 'k' => $token ?? ($item->visibility === 'unlisted' ? $item->share_token : null)]));
    $sub = collect([$item->dateLabel(), $item->source])->filter()->join(' · ');
@endphp
<a href="{{ $url }}" {{ $attributes->class(['ar-card', 'fade']) }}>
    <span class="ar-card-face"><x-archive-face :item="$item" /></span>
    <span class="ar-card-meta">
        <span class="ar-no">No. {{ $item->accession() }}</span>
        <span class="label label-gold">{{ $item->typeLabel() }}</span>
        @if ($item->relationLoaded('pressItems') && $item->pressItems->isNotEmpty())
            <span class="ar-flag">{{ __('site.press') }}</span>
        @endif
    </span>
    <b class="ar-card-title">{{ $item->t('title') }}</b>
    @if ($sub !== '')<span class="ar-card-sub">{{ $sub }}</span>@endif
</a>
