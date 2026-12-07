{{-- Arama katmanı: yazdıkça canlı öneriler (sayfalar + içerik), klavyeyle gezinme, son aramalar --}}
@php $quick = \App\Support\SiteSearch::pages(); @endphp
<div class="search-layer" id="search-layer" role="dialog" aria-modal="true" aria-label="{{ __('site.search') }}" aria-hidden="true"
     data-suggest="{{ lroute('search.suggest') }}"
     data-l-loading="{{ __('site.search_ui.loading') }}" data-l-all="{{ __('site.search_ui.all') }}"
     data-l-none="{{ __('site.search_ui.none') }}" data-l-none-hint="{{ __('site.search_ui.none_hint') }}"
     data-l-count="{{ __('site.search_ui.count') }}">
    <div class="sl-veil" data-search-close aria-hidden="true"></div>
    <div class="sl-panel">
        <div class="sl-top">
            <span class="sl-kicker"><i aria-hidden="true"></i>{{ __('site.search_ui.kicker') }}</span>
            <button type="button" class="sl-close" data-search-close>{{ __('site.search_ui.close') }} <span aria-hidden="true">×</span></button>
        </div>

        <form action="{{ lroute('search') }}" method="get" role="search" class="sl-form">
            <svg class="sl-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>
            <label for="global-q" class="visually-hidden">{{ __('site.search') }}</label>
            <input id="global-q" type="search" name="q" placeholder="{{ __('site.search_ui.placeholder') }}" autocomplete="off" spellcheck="false"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sl-results">
            <button type="button" class="sl-clear" hidden>{{ __('site.search_ui.clear') }}</button>
            <button type="submit" class="sl-go" aria-label="{{ __('site.search_ui.go') }}">
                <svg viewBox="0 0 26 10" fill="none" stroke="currentColor" aria-hidden="true"><path d="M0 5h25M21 1l4 4-4 4"/></svg>
            </button>
            <span class="sl-line" aria-hidden="true"></span>
        </form>

        <div class="sl-keys" aria-hidden="true">
            <span><kbd>↑</kbd><kbd>↓</kbd> {{ __('site.search_ui.keys_move') }}</span>
            <span><kbd>Enter</kbd> {{ __('site.search_ui.keys_open') }}</span>
            <span><kbd>Esc</kbd> {{ __('site.search_ui.keys_close') }}</span>
        </div>

        <div class="sl-body">
            <div class="sl-start">
                <div class="sl-recent" hidden>
                    <div class="sl-sub"><span>{{ __('site.search_ui.recent') }}</span><button type="button" class="sl-recent-clear">{{ __('site.search_ui.recent_clear') }}</button></div>
                    <ul class="sl-chips"></ul>
                </div>
                <div class="sl-sub"><span>{{ __('site.search_ui.pages') }}</span></div>
                <ul class="sl-pages">
                    @foreach ($quick as $p)
                        <li style="--k: {{ $loop->index }}">
                            <a href="{{ $p['url'] }}" class="sl-page">
                                <i>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</i>
                                <b>{{ $p['title'] }}</b>
                                <small>{{ $p['sub'] }}</small>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="sl-results" id="sl-results" role="listbox" aria-label="{{ __('site.search') }}" hidden></div>
        </div>
    </div>
</div>
