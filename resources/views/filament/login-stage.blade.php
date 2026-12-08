{{--
    Yönetim girişi sahnesi (yalnızca oturum açılmamışken, giriş ve şifre sıfırlama sayfalarında).
    Koyu, yaldızlı sahnede 3D cilt kitap: açılışta bir kez belirir ve kapağı aralanır; imleçle hafifçe eğilir;
    "Giriş yap" ile kapak tamamen açılır. Sürekli animasyon yok; yalnızca transform ve opacity.
--}}
@php
    $mono = setting('general.monogram', 'YC');
    $name = setting('general.site_name', 'Yelda Cumalıoğlu');
    $motto = tr(setting('footer.motto')) ?: __('site.footer.motto');
@endphp
<aside class="yc-stage" aria-hidden="true" data-yc-stage>
    <span class="yc-frame"><i></i><i></i><i></i><i></i></span>

    <div class="yc-top">
        <span class="yc-mark">
            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.1"><circle cx="32" cy="32" r="30.5"/><circle cx="32" cy="32" r="26.5" stroke-opacity=".35"/><text x="32" y="40" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-size="23" font-style="italic" fill="currentColor" stroke="none">{{ $mono }}</text></svg>
            <b>{{ $name }}</b>
        </span>
        <span class="yc-kicker">Yönetim · Kitaplık No. 01</span>
    </div>

    <div class="yc-scene">
        <div class="yc-tilt" data-yc-tilt>
            <div class="yc-book">
                {{-- arka kapak, sayfa bloğu ve sırt --}}
                <span class="yc-face yc-back"></span>
                <span class="yc-face yc-pages-r"></span>
                <span class="yc-face yc-pages-t"></span>
                <span class="yc-face yc-pages-b"></span>
                <span class="yc-face yc-spine"><em>{{ $name }}</em><i></i><i></i></span>

                {{-- ilk sayfa: ex libris --}}
                <span class="yc-face yc-leaf">
                    <small>Ex libris</small>
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1"><circle cx="32" cy="32" r="30"/><text x="32" y="40" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-size="23" font-style="italic" fill="currentColor" stroke="none">{{ $mono }}</text></svg>
                    <span class="yc-leaf-line">{{ emphasis($motto) }}</span>
                    <small class="yc-leaf-foot">İstanbul</small>
                </span>

                {{-- ön kapak: menteşeli; dışı bordo cilt + yaldız, içi ebru forza --}}
                <span class="yc-cover">
                    <span class="yc-face yc-cover-out">
                        <span class="yc-foil"></span>
                        <svg class="yc-cover-mono" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width=".9"><circle cx="32" cy="32" r="30"/><circle cx="32" cy="32" r="26.5" stroke-opacity=".45"/><text x="32" y="40" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-size="23" font-style="italic" fill="currentColor" stroke="none">{{ $mono }}</text></svg>
                        <b>{{ $name }}</b>
                        <small>Kitaplık</small>
                    </span>
                    <span class="yc-face yc-cover-in"></span>
                </span>
            </div>
            <span class="yc-shadow"></span>
        </div>
    </div>

    <div class="yc-bottom">
        <p class="yc-motto">{{ emphasis($motto) }}</p>
        <span class="yc-sub">Destek Medya Grubu · İstanbul</span>
    </div>
</aside>
