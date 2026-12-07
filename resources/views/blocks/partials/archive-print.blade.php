{{-- Albüm sayfasına köşeliklerle tutturulmuş bir baskı: fotoğraf kendi oranında, kırpılmadan --}}
<a href="{{ $url }}" @class(['ha-print', 'is-big' => $big]) style="--k: {{ $k }}">
    <span class="ha-mount">
        @if ($src)
            @php $r = $item->ratio(); @endphp
            <img src="{{ $src }}" alt="{{ $title }}" width="{{ (int) round(1000 * $r) }}" height="1000" loading="lazy" decoding="async">
        @else
            <x-archive-face :item="$item" class="ha-face" />
        @endif
        <i class="ha-c" aria-hidden="true"></i><i class="ha-c" aria-hidden="true"></i><i class="ha-c" aria-hidden="true"></i><i class="ha-c" aria-hidden="true"></i>
    </span>
    <span class="ha-cap">
        @if ($meta !== '')<span class="ha-meta">{{ $meta }}</span>@endif
        @if ($title !== '')<span class="ha-title">{{ $title }}</span>@endif
    </span>
</a>
