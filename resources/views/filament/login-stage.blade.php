{{--
    Yönetim girişi sahnesi (yalnızca oturum açılmamışken, giriş ve şifre sıfırlama sayfalarında).
    Koyu, yaldızlı sahnede altın tozundan toplanan portre: açılışta noktalar bir kez bir araya gelip
    fotoğrafı oluşturur, ardından gerçek fotoğraf netleşir; imleçle portre ve kenar tozları derinlikli
    hareket eder; "Giriş yap" ile portre yeniden toza dağılır. Sürekli animasyon yok.
    Fotoğraf kesilmez, oranı korunur; yalnızca kenarları koyu zemine yumuşakça karışır.
--}}
@php
    $mono = setting('general.monogram', 'YC');
    $name = setting('general.site_name', 'Yelda Cumalıoğlu');
    $motto = tr(setting('footer.motto')) ?: __('site.footer.motto');
@endphp
<aside class="yc-stage" aria-hidden="true" data-yc-stage>
    <canvas class="yc-dust" data-yc-canvas></canvas>
    <span class="yc-frame"><i></i><i></i><i></i><i></i></span>

    <div class="yc-top">
        <span class="yc-mark">
            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.1"><circle cx="32" cy="32" r="30.5"/><circle cx="32" cy="32" r="26.5" stroke-opacity=".35"/><text x="32" y="40" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-size="23" font-style="italic" fill="currentColor" stroke="none">{{ $mono }}</text></svg>
            <b>{{ $name }}</b>
        </span>
        <span class="yc-kicker">Yönetim paneli</span>
    </div>

    <div class="yc-scene">
        <figure class="yc-portrait" data-yc-tilt>
            <span class="yc-photo" data-yc-photo>
                <img src="{{ asset('images/yelda-portre.webp') }}" width="477" height="700" alt="" decoding="async" data-yc-img>
            </span>
            {{-- kemerli yaldız paspartu: fotoğrafın önünde, derinlikte durur --}}
            <span class="yc-arch"></span>
            <span class="yc-star">✦</span>
        </figure>
    </div>

    <div class="yc-bottom">
        <p class="yc-motto">{{ emphasis($motto) }}</p>
        <span class="yc-sub">Destek Medya Grubu · İstanbul</span>
    </div>
</aside>
