{{-- Çerez tercih paneli: seçim tarayıcıda saklanır; istatistik onayı geri alınırsa sayfa yenilenir ve ölçüm durur --}}
<div class="lg-consent" data-consent-panel>
    <div class="lg-consent-head">
        <b>{{ __('site.legal_ui.consent.title') }}</b>
        <span class="lg-consent-state" data-consent-none>{{ __('site.legal_ui.consent.none') }}</span>
    </div>
    <ul class="lg-consent-rows">
        <li>
            <span><b>{{ __('site.legal_ui.consent.essential') }}</b><small>{{ __('site.legal_ui.consent.essential_note') }}</small></span>
            <i class="lg-switch is-on is-locked" aria-hidden="true"></i>
            <em>{{ __('site.legal_ui.consent.on') }}</em>
        </li>
        <li>
            <span><b>{{ __('site.legal_ui.consent.stats') }}</b><small>{{ __('site.legal_ui.consent.stats_note') }}</small></span>
            <i class="lg-switch" data-consent-switch aria-hidden="true"></i>
            <em data-consent-label data-on="{{ __('site.legal_ui.consent.on') }}" data-off="{{ __('site.legal_ui.consent.off') }}">{{ __('site.legal_ui.consent.off') }}</em>
        </li>
    </ul>
    <div class="lg-consent-acts">
        <button type="button" class="lg-btn is-solid" data-consent-set="all">{{ __('site.legal_ui.consent.accept') }}</button>
        <button type="button" class="lg-btn" data-consent-set="essential">{{ __('site.legal_ui.consent.decline') }}</button>
        <span class="lg-consent-saved" role="status" data-consent-saved>{{ __('site.legal_ui.consent.saved') }}</span>
    </div>
</div>
