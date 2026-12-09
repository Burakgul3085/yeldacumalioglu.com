@extends('layouts.site')

@php
    $siteName = setting('general.site_name', 'Yelda Cumalıoğlu');
    $email = setting('contact.email');
    $phone = setting('contact.phone');
    $address = trim((string) tr(setting('contact.address')));
    $hours = trim((string) tr(setting('contact.hours')));
    $response = trim((string) tr(setting('contact.response'))) ?: __('site.contact_page.response');
    $socials = collect(setting('social.accounts', []))->filter(fn ($s) => filled($s['url'] ?? null))->values();
    $mapUrl = setting('contact.map_url');
    $mapSrc = \App\Support\MapLink::embed($mapUrl, $address ?: null);
    $mapOpen = \App\Support\MapLink::open($mapUrl, $address ?: null);
    $place = \App\Support\MapLink::label($mapUrl);
    $mapCap = $address !== '' ? \Illuminate\Support\Str::of($address)->explode("
")->first() : ($place ?: $siteName);
    $hasDirect = filled($email) || filled($phone) || $address !== '' || $hours !== '';
@endphp

@section('content')
    {{-- ============ Giriş: başlık + kartvizit ============ --}}
    <section class="ct-hero">
        <div class="wrap ct-hero-grid">
            <div class="ct-intro">
                <div class="crumb fade"><a class="label" href="{{ lroute('home') }}">{{ $siteName }}</a><span class="label">/</span><span class="label label-gold">{{ __('site.contact') }}</span></div>
                <h1 class="fade">{{ emphasis(__('site.contact')) }}</h1>
                @if ($lede = tr(setting('contact.intro')))
                    <p class="ct-lede fade">{{ $lede }}</p>
                @endif
                <p class="ct-response fade"><i aria-hidden="true"></i>{{ $response }}</p>
                <nav class="ct-jump fade" aria-label="{{ __('site.contact') }}">
                    <a href="#form"><span>{{ __('site.contact_page.to_form') }}</span><x-arrow /></a>
                    @if ($mapSrc)
                        <a href="#harita"><span>{{ __('site.contact_page.to_map') }}</span><x-arrow /></a>
                    @endif
                </nav>
            </div>

            <aside class="ct-card" aria-label="{{ __('site.contact_page.direct') }}">
                <div class="ct-card-in">
                    <header class="ct-card-head">
                        <x-monogram :text="setting('general.monogram', 'YC')" class="ct-card-mono" />
                        <div>
                            <span class="ct-card-name">{{ $siteName }}</span>
                            <span class="label">{{ __('site.contact_page.direct') }}</span>
                        </div>
                    </header>

                    @if ($hasDirect)
                        <dl class="ct-lines">
                            @if ($email)
                                <div class="ct-line">
                                    <dt class="label">{{ __('site.form.email') }}</dt>
                                    <dd><a href="mailto:{{ $email }}">{{ $email }}</a>
                                        <button type="button" class="ct-copy" data-copy="{{ $email }}" data-done="{{ __('site.contact_page.copied') }}">{{ __('site.contact_page.copy') }}</button></dd>
                                </div>
                            @endif
                            @if ($phone)
                                <div class="ct-line">
                                    <dt class="label">{{ __('site.form.phone') }}</dt>
                                    <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a>
                                        <button type="button" class="ct-copy" data-copy="{{ $phone }}" data-done="{{ __('site.contact_page.copied') }}">{{ __('site.contact_page.copy') }}</button></dd>
                                </div>
                            @endif
                            @if ($address !== '')
                                <div class="ct-line">
                                    <dt class="label">{{ __('site.contact_page.address') }}</dt>
                                    <dd class="ct-addr">{{ $address }}</dd>
                                </div>
                            @endif
                            @if ($hours !== '')
                                <div class="ct-line">
                                    <dt class="label">{{ __('site.contact_page.hours') }}</dt>
                                    <dd class="ct-addr">{{ $hours }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="ct-card-empty">{{ __('site.contact_page.card_empty') }}</p>
                    @endif

                    @if ($socials->isNotEmpty())
                        <ul class="ct-socials">
                            @foreach ($socials as $s)
                                <li>
                                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener me" aria-label="{{ ($s['label'] ?? null) ?: \Illuminate\Support\Str::headline($s['platform'] ?? 'web') }}">
                                        <x-social-icon :platform="$s['platform'] ?? 'web'" />
                                        <span>{{ ($s['handle'] ?? null) ?: social_handle($s['url']) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    {{-- ============ Mektup formu ============ --}}
    <section class="ct-write" id="form">
        <div class="wrap ct-write-grid{{ $mapSrc ? ' has-map' : '' }}">
            <header class="ct-write-head">
                <span class="label label-gold fade">{{ __('site.contact_page.write_label') }}</span>
                <h2 class="fade">{{ emphasis(__('site.contact_page.write_heading')) }}</h2>
                <p class="fade">{{ __('site.contact_page.write_lede') }}</p>
                <ol class="ct-steps fade">
                    @foreach (__('site.contact_page.steps') as $i => $step)
                        <li><b>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</b><span>{{ $step }}</span></li>
                    @endforeach
                </ol>
            </header>

            <div class="ct-letter">
                <svg class="ct-postmark" viewBox="0 0 120 120" aria-hidden="true">
                    <defs><path id="ct-pm" d="M60 60 m-44 0 a44 44 0 1 1 88 0 a44 44 0 1 1 -88 0"/></defs>
                    <circle cx="60" cy="60" r="56" fill="none" stroke="currentColor" stroke-width=".8"/>
                    <circle cx="60" cy="60" r="34" fill="none" stroke="currentColor" stroke-width=".6"/>
                    <text font-family="Inter Variable, Inter, sans-serif" font-size="8.2" letter-spacing="2.2" fill="currentColor"><textPath href="#ct-pm" textLength="272" lengthAdjust="spacing">{{ mb_strtoupper($siteName, 'UTF-8') }} · {{ mb_strtoupper(__('site.contact'), 'UTF-8') }} · </textPath></text>
                    <text x="60" y="66" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-style="italic" font-size="20" fill="currentColor">{{ now()->year }}</text>
                </svg>

                @if (session('sent'))
                    <div class="ct-sent" role="status">
                        <span class="ct-seal" aria-hidden="true"><x-monogram :text="setting('general.monogram', 'YC')" /></span>
                        <h3>{{ emphasis(__('site.contact_page.sent_title')) }}</h3>
                        <p>{{ __('site.contact_page.sent_text') }}</p>
                        <a class="ct-again" href="{{ lroute('contact') }}#form">{{ __('site.contact_page.sent_again') }} <x-arrow /></a>
                    </div>
                @else
                    <p class="ct-salute">{{ __('site.contact_page.salutation', ['name' => $siteName]) }}</p>

                    <form class="ct-form" method="post" action="{{ lroute('contact.send') }}" novalidate>
                        @csrf
                        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

                        @if ($topics->isNotEmpty())
                            <fieldset class="ct-topics">
                                <legend class="label">{{ __('site.form.topic') }}</legend>
                                <div>
                                    @foreach ($topics as $t)
                                        <label><input type="radio" name="topic" value="{{ $t['key'] }}" @checked(old('topic', $presetTopic ?? $topics->first()['key']) === $t['key'])><span>{{ tr($t['label']) }}</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif

                        <div class="ct-row">
                            <div class="ct-field @error('name') has-err @enderror">
                                <input id="c-name" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder=" ">
                                <label for="c-name">{{ __('site.form.name') }}</label><i aria-hidden="true"></i>
                                @error('name') <p class="err">{{ $message }}</p> @enderror
                            </div>
                            <div class="ct-field @error('email') has-err @enderror">
                                <input id="c-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder=" ">
                                <label for="c-email">{{ __('site.form.email') }}</label><i aria-hidden="true"></i>
                                @error('email') <p class="err">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="ct-row">
                            <div class="ct-field">
                                <input id="c-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder=" ">
                                <label for="c-phone">{{ __('site.form.phone') }} <small>{{ __('site.form.optional') }}</small></label><i aria-hidden="true"></i>
                            </div>
                            <div class="ct-field">
                                <input id="c-org" name="organization" value="{{ old('organization') }}" autocomplete="organization" placeholder=" ">
                                <label for="c-org">{{ __('site.form.organization') }} <small>{{ __('site.form.optional') }}</small></label><i aria-hidden="true"></i>
                            </div>
                        </div>
                        <div class="ct-field ct-body @error('body') has-err @enderror">
                            <label for="c-body" class="label">{{ __('site.form.message') }}</label>
                            <textarea id="c-body" name="body" required rows="6">{{ old('body') }}</textarea>
                            @error('body') <p class="err">{{ $message }}</p> @enderror
                        </div>

                        <div class="ct-foot">
                            <label class="ct-check">
                                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                                <span class="ct-box" aria-hidden="true"></span>
                                <span>{{ tr(setting('legal.form_consent')) ?: __('site.form.consent') }} <a href="{{ lroute('privacy') }}">{{ __('site.privacy') }}</a></span>
                            </label>
                            @error('consent') <p class="err">{{ $message }}</p> @enderror
                            <button type="submit" class="ct-send"><span>{{ __('site.form.send') }}</span><x-arrow /></button>
                        </div>
                    </form>
                @endif
            </div>

            @if ($mapSrc)
                <div class="ct-visit fade" id="harita">
                    <div class="ct-visit-head">
                        <div>
                            <span class="label label-gold">{{ __('site.contact_page.visit_label') }}</span>
                            <h3>{{ emphasis(__('site.contact_page.visit_heading')) }}</h3>
                        </div>
                        @if ($mapOpen)
                            <a class="ct-dir" href="{{ $mapOpen }}" target="_blank" rel="noopener">{{ __('site.contact_page.directions') }}
                                <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg></a>
                        @endif
                    </div>
                    @if ($address !== '' || $place || $hours !== '')
                        <div class="ct-visit-meta">
                            @if ($address !== '' || $place)
                                <p class="ct-visit-addr">{{ $address !== '' ? $address : $place }}</p>
                            @endif
                            @if ($hours !== '')
                                <p class="ct-visit-hours"><span class="label">{{ __('site.contact_page.hours') }}</span>{{ $hours }}</p>
                            @endif
                        </div>
                    @endif
                    <figure class="ct-map" data-map data-src="{{ $mapSrc }}">
                        <div class="ct-map-frame">
                            <div class="ct-map-facade">
                                <svg class="ct-map-art" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                    <g fill="none" stroke="currentColor" stroke-width=".7" opacity=".55">
                                        <path d="M-10 70 C80 60 140 95 230 80 S360 40 420 55"/><path d="M-10 175 C90 160 170 200 260 182 S370 150 420 165"/>
                                        <path d="M70 -10 C80 70 60 160 95 270"/><path d="M190 -10 C175 80 215 170 200 270"/><path d="M310 -10 C320 90 290 180 330 270"/>
                                    </g>
                                    <g fill="none" stroke="currentColor" stroke-width=".35" opacity=".4">
                                        <path d="M-10 120 L420 112"/><path d="M-10 225 L420 215"/><path d="M130 -10 L140 270"/><path d="M255 -10 L250 270"/><path d="M375 -10 L365 270"/>
                                        <path d="M20 20 L120 140"/><path d="M280 30 L390 120"/>
                                    </g>
                                </svg>
                                <span class="ct-pin" aria-hidden="true"><svg viewBox="0 0 24 32"><path d="M12 31s10-11.2 10-19A10 10 0 0 0 2 12c0 7.8 10 19 10 19Z" fill="currentColor"/><circle cx="12" cy="12" r="3.6" fill="var(--card)"/></svg></span>
                                <button type="button" class="ct-map-load" data-map-load>{{ __('site.contact_page.map_show') }}</button>
                                <small>{{ __('site.contact_page.map_note') }}</small>
                            </div>
                        </div>
                        <figcaption>
                            <span class="ct-map-cap">{{ $mapCap }}</span>
                            <span class="ct-map-src">{{ __('site.contact_page.map_source') }}</span>
                        </figcaption>
                    </figure>
                </div>
            @endif
        </div>
    </section>
@endsection
