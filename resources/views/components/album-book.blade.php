@props(['album', 'n' => 1, 'size' => 'large'])
{{-- Ciltli bir fotoğraf albümü: bez kapak, yaldızlı çerçeve, kapağa köşeliklerle tutturulmuş fotoğraf (kırpılmadan) --}}
@php
    $photo = $album->coverPhoto($size === 'large' ? 'large' : 'medium');
    $mono = setting('general.monogram', 'YC');
    $tones = ['wine', 'moss', 'tobacco', 'ink'];
@endphp
<span {{ $attributes->class(['alb', 'alb-'.$tones[($n - 1) % 4]]) }}>
    <span class="alb-pages" aria-hidden="true"></span>
    <span class="alb-ribbon" aria-hidden="true"></span>
    <span class="alb-cover">
        <span class="alb-no" aria-hidden="true">{{ roman($n) }}</span>
        @if ($photo)
            <span class="alb-photo" style="--r: {{ $photo['ratio'] }}">
                <img src="{{ $photo['src'] }}" alt="" loading="lazy" decoding="async">
                <i class="alb-c" aria-hidden="true"></i><i class="alb-c" aria-hidden="true"></i><i class="alb-c" aria-hidden="true"></i><i class="alb-c" aria-hidden="true"></i>
            </span>
        @else
            <span class="alb-seal" aria-hidden="true">{{ $mono }}</span>
        @endif
        <span class="alb-title">{{ $album->t('title') }}</span>
    </span>
</span>
