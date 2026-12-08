{{-- Kitabın tek bir sayfası. $p: ['kind' => title|photo|note|end, 'item' => ?], $num: sayfa numarası, $side: left|right --}}
<div class="hb-paper">
    <span class="hb-head" aria-hidden="true">{{ $side === 'left' ? __('site.archive') : $siteName }}</span>

    @switch($p['kind'])
        @case('title')
            <div class="hb-title">
                <span class="hb-seal" aria-hidden="true">{{ $mono }}</span>
                <span class="hb-kicker">{{ __('site.archive_page.side') }}</span>
                <span class="hb-name">{{ $siteName }}</span>
                <span class="hb-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <span class="hb-sub">{{ __('site.archive_page.count', ['count' => $items->count()]) }}@if ($span) · {{ $span }}@endif</span>
            </div>
            @break

        @case('photo')
            @php
                $item = $p['item'];
                $src = $item->previewUrl('medium');
                $title = trim((string) $item->t('title'));
                $meta = collect([$item->typeLabel(), $item->dateLabel()])->filter()->join(' · ');
            @endphp
            <a class="hb-print" href="{{ lroute('archive.show', ['item' => $item->slug]) }}" draggable="false">
                <span class="hb-mount">
                    @if ($src)
                        @php $r = $item->ratio(); @endphp
                        <img src="{{ $src }}" alt="{{ $title }}" width="{{ (int) round(1000 * $r) }}" height="1000" loading="lazy" decoding="async" draggable="false">
                    @else
                        <x-archive-face :item="$item" class="hb-face" />
                    @endif
                    <i class="hb-c" aria-hidden="true"></i><i class="hb-c" aria-hidden="true"></i><i class="hb-c" aria-hidden="true"></i><i class="hb-c" aria-hidden="true"></i>
                </span>
                <span class="hb-cap">
                    @if ($meta !== '')<span class="hb-meta">{{ $meta }}</span>@endif
                    @if ($title !== '')<span class="hb-ttl">{{ $title }}</span>@endif
                </span>
            </a>
            @break

        @case('note')
            <div class="hb-note">
                <span class="hb-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <p>{{ __('site.archive_page.lede') }}</p>
                <span class="hb-orn" aria-hidden="true"><i></i>✦<i></i></span>
            </div>
            @break

        @case('end')
            <div class="hb-title hb-close">
                <span class="hb-kicker">{{ __('site.archive') }}</span>
                <span class="hb-name">{{ emphasis(__('site.archive_page.book_more')) }}</span>
                <span class="hb-orn" aria-hidden="true"><i></i>✦<i></i></span>
                <p class="hb-sub">{{ __('site.archive_page.book_more_text') }}</p>
                <a class="hb-go" href="{{ lroute('archive.index') }}" draggable="false">{{ filled($label) ? $label : __('site.archive') }} <x-arrow /></a>
            </div>
            @break
    @endswitch

    <span class="hb-folio" aria-hidden="true">{{ $num }}</span>
    {{-- çevrilirken beliren kıvrım ışığı ve kırışıklar; köşeye gelince kıvrılan kulak --}}
    <i class="hb-crease" aria-hidden="true"></i><i class="hb-dog" aria-hidden="true"></i>
</div>
