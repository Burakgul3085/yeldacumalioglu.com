{{--
    Kod adımının üst bölümü: adım göstergesi (Şifre ✓ — Kod) ve zarf.
    Zarf açılışta bir kez oynar: mektup zarftan yukarı kayar, üstüne mühür basılır (yalnızca transform / opacity).
--}}
<div class="yc-code-intro">
    <ol class="yc-steps" aria-label="Giriş adımları">
        <li class="is-done">
            <span class="yc-step-dot"><svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M2.5 6.2 5 8.6l4.6-5"/></svg></span>
            <span class="yc-step-label">Şifre</span>
        </li>
        <li class="yc-step-line" aria-hidden="true"><i></i></li>
        <li class="is-current" aria-current="step">
            <span class="yc-step-dot">2</span>
            <span class="yc-step-label">E-posta kodu</span>
        </li>
    </ol>

    <div class="yc-mail">
        <svg class="yc-envelope" viewBox="0 0 72 60" fill="none" aria-hidden="true">
            <path class="yc-env-back" d="M6 26 36 8l30 18v28H6z"/>
            <g class="yc-env-letter">
                <rect x="14" y="10" width="44" height="34" rx="1"/>
                <path d="M21 19h30M21 25h30M21 31h20"/>
            </g>
            <path class="yc-env-front" d="M6 26l30 19 30-19v28H6z"/>
            <path class="yc-env-fold" d="M6 54l23-15M66 54 43 39"/>
            <g class="yc-env-seal">
                <circle cx="36" cy="45" r="6.2"/>
                <text x="36" y="47.6" text-anchor="middle">{{ mb_substr((string) setting('general.monogram', 'YC'), 0, 1) }}</text>
            </g>
        </svg>
        <p class="yc-mail-text">
            @if ($email)
                <b>{{ $email }}</b> adresine 6 haneli bir doğrulama kodu gönderdik.
            @else
                E-posta adresinize 6 haneli bir doğrulama kodu gönderdik.
            @endif
            <span>Birkaç dakika içinde gelmezse gereksiz (spam) klasörüne de bakın.</span>
        </p>
    </div>
</div>
