@php
    $seo = app(\App\Support\Seo::class);
    $locale = app()->getLocale();
    $theme = setting('appearance.default_theme', 'auto');
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $monogram = setting('general.monogram', 'YC');
    $accent = setting('appearance.accent', '#6E1A1F');
    $gold = setting('appearance.gold', '#A8864A');
    $enEnabled = setting('general.en_enabled', true);
    $socials = collect(setting('social.accounts', []));
    $favicon = storage_url(setting('media.favicon'));
@endphp
<!doctype html>
<html lang="{{ $locale }}" data-theme="{{ $theme === 'dark' ? 'dark' : 'light' }}" @class(['no-anim' => ! setting('appearance.animations', true)])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->fullTitle() }}</title>
    @if ($desc = $seo->metaDescription())
        <meta name="description" content="{{ $desc }}">
    @endif
    <meta name="robots" content="{{ $seo->robots() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @if ($enEnabled)
        <link rel="alternate" hreflang="tr" href="{{ \App\Support\Locale::switchUrl('tr') }}">
        <link rel="alternate" hreflang="en" href="{{ \App\Support\Locale::switchUrl('en') }}">
        <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Locale::switchUrl('tr') }}">
    @endif
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title ?? $seo->fullTitle() }}">
    @if ($desc)<meta property="og:description" content="{{ $desc }}">@endif
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ $locale === 'tr' ? 'tr_TR' : 'en_GB' }}">
    @if ($img = $seo->imageUrl())
        <meta property="og:image" content="{{ $img }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    @if ($v = setting('seo.google_verification'))
        <meta name="google-site-verification" content="{{ $v }}">
    @endif
    @if ($favicon)
        <link rel="icon" href="{{ $favicon }}">
        <link rel="apple-touch-icon" href="{{ $favicon }}">
    @else
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @endif
    <meta name="theme-color" content="#F3EEE4" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0E1016" media="(prefers-color-scheme: dark)">

    {{-- Tema: sayfa çizilmeden önce belirlenir (yanıp sönmeyi önler) --}}
    <script>
        (function () {
            var d = document.documentElement, s = null;
            try { s = localStorage.getItem('yc-theme'); } catch (e) {}
            var t = s || @js($theme);
            if (t === 'auto') t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            d.dataset.theme = t;
        })();
    </script>
    <style>:root{--accent-day:{{ $accent }};--gold-base:{{ $gold }}}</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach ($seo->schema as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    @stack('head')
</head>
<body @class(['has-texture' => setting('appearance.paper_texture', true)]) data-ga="{{ setting('seo.ga_id') }}">
<a href="#main" class="skip">{{ __('site.skip') }}</a>

<header class="site-header">
    <div class="wrap bar">
        <a href="{{ lroute('home') }}" class="mono" aria-label="{{ $siteName }}">
            <x-monogram :text="$monogram" />
            <span>{{ $siteName }}</span>
        </a>

        <nav class="nav" aria-label="{{ __('site.menu') }}">
            <ul>
                @foreach ($headerMenu as $item)
                    <li><a href="{{ $item->href() }}" @if ($item->new_tab) target="_blank" rel="noopener" @endif @if ($item->isCurrent()) aria-current="page" @endif>{{ $item->t('label') }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="tools">
            @if ($enEnabled)
                <span class="lang">
                    @foreach (\App\Support\Locale::SUPPORTED as $code => $name)
                        @if ($code === $locale)
                            <b>{{ strtoupper($code) }}</b>
                        @else
                            <a href="{{ \App\Support\Locale::switchUrl($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $name }}">{{ strtoupper($code) }}</a>
                        @endif
                        @if (! $loop->last) <span style="color:var(--muted)">/</span> @endif
                    @endforeach
                </span>
            @endif
            <button type="button" class="icon-btn" data-search-open aria-label="{{ __('site.search') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
            </button>
            <button type="button" class="icon-btn" data-theme-toggle aria-label="{{ __('site.theme_toggle') }}">
                <svg class="theme-ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg>
                <svg class="theme-ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg>
            </button>
            <button type="button" class="icon-btn menu-btn" data-menu-open aria-label="{{ __('site.menu') }}" aria-controls="drawer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M4 9h16M4 15h16"/></svg>
            </button>
        </div>
    </div>
</header>

<div class="drawer" id="drawer" aria-hidden="true">
    <button type="button" class="icon-btn drawer-close" data-menu-close aria-label="{{ __('site.close') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    <ul>
        @foreach ($headerMenu as $item)
            <li><a href="{{ $item->href() }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $item->t('label') }}</a></li>
        @endforeach
    </ul>
    <div class="drawer-foot">
        @if ($enEnabled)
            <a class="label" href="{{ \App\Support\Locale::switchUrl($locale === 'tr' ? 'en' : 'tr') }}">{{ __('site.lang_switch') }}</a>
        @endif
        <button type="button" class="icon-btn" data-theme-toggle aria-label="{{ __('site.theme_toggle') }}">
            <svg class="theme-ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></svg>
            <svg class="theme-ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="12" cy="12" r="4.2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22"/></svg>
        </button>
    </div>
</div>

<div class="search-layer" id="search-layer" role="dialog" aria-label="{{ __('site.search') }}">
    <form action="{{ lroute('search') }}" method="get" role="search">
        <label for="global-q" class="visually-hidden">{{ __('site.search') }}</label>
        <input id="global-q" type="search" name="q" placeholder="{{ __('site.search_placeholder') }}" autocomplete="off">
        <button type="submit" class="icon-btn" aria-label="{{ __('site.search') }}" style="align-self:center">
            <svg viewBox="0 0 26 10" fill="none" stroke="currentColor"><path d="M0 5h25M21 1l4 4-4 4"/></svg>
        </button>
    </form>
</div>

<main id="main">
    @yield('content')
</main>

<footer class="site-footer" id="bulten">
    <div class="wrap">
        <div class="foot">
            <div>
                <span class="label">{{ __('site.newsletter.label') }}</span>
                <h3>{{ emphasis(tr(setting('contact.newsletter_heading')) ?: __('site.newsletter.heading')) }}</h3>
                @if (session('subscribed'))
                    <p class="serif" style="margin-top:24px;font-size:22px;font-style:italic">{{ __('site.newsletter.done') }}</p>
                @else
                    <form class="news-form" method="post" action="{{ lroute('newsletter.subscribe') }}">
                        @csrf
                        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div class="line">
                            <label for="nl-email" class="visually-hidden">{{ __('site.form.email') }}</label>
                            <input id="nl-email" type="email" name="email" required placeholder="{{ __('site.newsletter.placeholder') }}" value="{{ old('email') }}">
                            <button type="submit">{{ __('site.newsletter.button') }}</button>
                        </div>
                        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>{{ __('site.newsletter.consent') }}</span></label>
                        @error('email', 'newsletter') <p class="field"><span class="err">{{ $message }}</span></p> @enderror
                    </form>
                @endif
            </div>
            <div>
                <span class="label">{{ __('site.contact_col') }}</span>
                <ul>
                    @foreach ($footerMenu as $item)
                        <li><a class="ulink" href="{{ $item->href() }}">{{ $item->t('label') }}</a></li>
                    @endforeach
                    @if ($email = setting('contact.email'))
                        <li><a class="ulink" href="mailto:{{ $email }}">{{ $email }}</a></li>
                    @endif
                </ul>
            </div>
            <div>
                <span class="label">{{ __('site.follow') }}</span>
                <ul>
                    @foreach ($socials as $s)
                        <li><a class="ulink" href="{{ $s['url'] }}" target="_blank" rel="noopener me">{{ $s['label'] ?: \Illuminate\Support\Str::headline($s['platform']) }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="colo">
            <i>{{ tr(setting('general.colophon')) ?: 'Bu sayfa Cormorant Garamond ve Inter harfleriyle dizilmiştir.' }}</i>
            <nav aria-label="Yasal">
                <a href="{{ lroute('privacy') }}">{{ __('site.privacy') }}</a>
                <a href="{{ lroute('cookies') }}">{{ __('site.cookie_policy') }}</a>
            </nav>
            <span>© {{ now()->year }} {{ $siteName }}</span>
        </div>
    </div>
</footer>

<div class="cookie" id="cookie" role="region" aria-label="Çerez">
    <p>{{ tr(setting('legal.cookie_banner')) ?: __('site.cookie.text') }}</p>
    <div class="acts">
        <button type="button" class="primary" data-accept>{{ __('site.cookie.accept') }}</button>
        <button type="button" data-decline>{{ __('site.cookie.decline') }}</button>
        <a class="label" href="{{ lroute('cookies') }}">{{ __('site.cookie.more') }}</a>
    </div>
</div>
@stack('scripts')
</body>
</html>
