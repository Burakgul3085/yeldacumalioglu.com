@props(['title', 'label' => null, 'lede' => null])
<section class="page-hero">
    <div class="wrap">
        @if ($label)
            <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ setting('general.site_name', 'Yelda Cumalıoğlu') }}</a><span class="label">/</span><span class="label label-gold">{{ $label }}</span></div>
        @endif
        <h1 class="fade">{{ emphasis($title) }}</h1>
        @if ($lede)
            <p class="lede fade">{{ $lede }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
