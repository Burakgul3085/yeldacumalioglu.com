{{--
    Kod adımının alt bölümü. Geri sayımlar tarayıcıda (admin-login.js) işler; sunucu saatiyle
    tarayıcı saati arasındaki fark data-now ile düzeltilir.
--}}
<div class="yc-code-outro" data-yc-code-timer data-expires="{{ $expiresAt }}" data-resend="{{ $resendAt }}" data-now="{{ time() }}">
    <p class="yc-code-meta yc-timer">
        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.1" aria-hidden="true"><circle cx="8" cy="8.6" r="5.9"/><path d="M8 5.6v3.2l2 1.3M6.4 1.6h3.2"/></svg>
        <span data-yc-timer-text>Kodun geçerlilik süresi: <b data-yc-left>{{ sprintf('%d:%02d', intdiv(max(0, $expiresAt - time()), 60), max(0, $expiresAt - time()) % 60) }}</b></span>
    </p>
    <p class="yc-code-meta">
        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.1" aria-hidden="true"><path d="M8 1.6 2.8 3.6v4c0 3.2 2.2 5.6 5.2 6.8 3-1.2 5.2-3.6 5.2-6.8v-4z"/><path d="m5.8 8 1.6 1.6 3-3.2"/></svg>
        <span>Kodu girdiğiniz bu tarayıcı <b>30 gün</b> hatırlanır.</span>
    </p>
    <button type="button" class="yc-back" wire:click="backToCredentials">
        <svg width="14" height="10" viewBox="0 0 14 10" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M13 5H1M5 1 1 5l4 4"/></svg>
        Farklı hesapla giriş yap
    </button>
</div>
