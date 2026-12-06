@php
    $motto = tr(setting('footer.motto')) ?: __('site.footer.motto');
    $sealText = tr(setting('footer.seal')) ?: __('site.footer.seal', ['name' => mb_strtoupper($siteName, 'UTF-8')]);
    $phone = setting('contact.phone');
    $address = tr(setting('contact.address'));
    $email = setting('contact.email');
@endphp
<footer class="site-footer" id="bulten">
    <div class="wrap">

        {{-- İmza bandı: ex libris mührü, kapanış cümlesi, başa dön --}}
        <div class="foot-sign fade">
            <div class="seal" aria-hidden="true">
                <svg viewBox="0 0 200 200" class="seal-ring">
                    <defs><path id="seal-path" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>
                    <text><textPath href="#seal-path" textLength="488">{{ $sealText }}</textPath></text>
                </svg>
                <x-monogram :text="setting('general.monogram', 'YC')" class="seal-mono" />
            </div>
            <p class="motto" data-motto>{{ emphasis($motto) }}</p>
            @if ($signature = storage_url(setting('media.signature')))
                <figure class="foot-signature">
                    <img src="{{ $signature }}" alt="{{ __('site.footer.signature', ['name' => $siteName]) }}" loading="lazy" decoding="async">
                </figure>
            @endif
            <a href="#top" class="to-top" data-to-top aria-label="{{ __('site.footer.back_top') }}">
                <span class="tt-ring">
                    <svg viewBox="0 0 60 60" fill="none" aria-hidden="true"><circle class="tt-track" cx="30" cy="30" r="28"/><circle class="tt-prog" cx="30" cy="30" r="28" pathLength="100"/></svg>
                    <svg class="tt-arrow" viewBox="0 0 10 22" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 21V1M1 5l4-4 4 4"/></svg>
                </span>
                <span>{{ __('site.footer.back_top') }}</span>
            </a>
        </div>

        <div class="foot">
            {{-- Bülten --}}
            <div class="foot-news">
                <span class="label">{{ __('site.newsletter.label') }}</span>
                <h3>{{ emphasis(tr(setting('contact.newsletter_heading')) ?: __('site.newsletter.heading')) }}</h3>
                @if (session('subscribed'))
                    <p class="serif done">{{ __('site.newsletter.done') }}</p>
                @else
                    <form class="news-form" method="post" action="{{ lroute('newsletter.subscribe') }}">
                        @csrf
                        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div class="line">
                            <label for="nl-email" class="visually-hidden">{{ __('site.form.email') }}</label>
                            <input id="nl-email" type="email" name="email" required placeholder="{{ __('site.newsletter.placeholder') }}" value="{{ old('email') }}">
                            <button type="submit">{{ __('site.newsletter.button') }} <x-arrow /></button>
                        </div>
                        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>{{ __('site.newsletter.consent') }}</span></label>
                        @error('email', 'newsletter') <p class="field"><span class="err">{{ $message }}</span></p> @enderror
                    </form>
                @endif
            </div>

            {{-- Keşfet: üst menü --}}
            <nav class="foot-col" aria-label="{{ __('site.footer.explore') }}">
                <span class="label">{{ __('site.footer.explore') }}</span>
                <ul>
                    @foreach ($headerMenu as $item)
                        <li><a class="ulink" href="{{ $item->href() }}">{{ $item->t('label') }}</a></li>
                    @endforeach
                </ul>
            </nav>

            {{-- İletişim: alt menü + iletişim bilgileri --}}
            <div class="foot-col">
                <span class="label">{{ __('site.contact_col') }}</span>
                <ul>
                    @foreach ($footerMenu as $item)
                        <li><a class="ulink" href="{{ $item->href() }}">{{ $item->t('label') }}</a></li>
                    @endforeach
                </ul>
                @if ($email || $phone || $address)
                    {{-- doğrudan ulaşım: Takip sütunundaki satırlarla aynı dil (halkalı simge, başlık, değer) --}}
                    <address class="foot-contact">
                        <span class="label label-gold">{{ __('site.footer.direct') }}</span>
                        <ul class="socials">
                            @if ($email)
                                <li><a href="mailto:{{ $email }}">
                                    <x-social-icon platform="mail" />
                                    <span class="s-text"><span class="s-name">{{ __('site.footer.mail') }}</span><span class="s-handle">{{ $email }}</span></span>
                                    <svg class="s-out" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg>
                                </a></li>
                            @endif
                            @if ($phone)
                                <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">
                                    <x-social-icon platform="phone" />
                                    <span class="s-text"><span class="s-name">{{ __('site.footer.call') }}</span><span class="s-handle">{{ $phone }}</span></span>
                                    <svg class="s-out" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg>
                                </a></li>
                            @endif
                            @if ($address)
                                <li><a href="{{ lroute('contact') }}#harita">
                                    <x-social-icon platform="pin" />
                                    <span class="s-text"><span class="s-name">{{ __('site.footer.visit') }}</span><span class="s-handle s-wrap">{{ $address }}</span></span>
                                    <svg class="s-out" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg>
                                </a></li>
                            @endif
                        </ul>
                    </address>
                @endif
            </div>

            {{-- Takip: sosyal medya --}}
            <div class="foot-col">
                <span class="label">{{ __('site.follow') }}</span>
                <ul class="socials">
                    @foreach ($socials as $s)
                        @continue(empty($s['url']))
                        <li>
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener me">
                                <x-social-icon :platform="$s['platform'] ?? 'web'" />
                                <span class="s-text">
                                    <span class="s-name">{{ ($s['label'] ?? null) ?: \Illuminate\Support\Str::headline($s['platform'] ?? 'web') }}</span>
                                    <span class="s-handle">{{ ($s['handle'] ?? null) ?: social_handle($s['url']) }}</span>
                                </span>
                                <svg class="s-out" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10L10 2M4 2h6v6"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Yayınevleri şeridi --}}
        @if (setting('footer.show_imprints', true) && $footerImprints->isNotEmpty())
            <div class="foot-imprints">
                <span class="label">{{ tr(setting('footer.imprints_label')) ?: __('site.footer.imprints') }}</span>
                <ul>
                    @foreach ($footerImprints as $imprint)
                        @php($logo = $imprint->getFirstMediaUrl('logo'))
                        @php($logoH = logo_height($imprint->getFirstMedia('logo'), 54, 30, 68))
                        <li>
                            <a href="{{ lroute('imprints.show', $imprint) }}" style="--spine: {{ $imprint->color }}" @class(['has-logo' => $logo]) title="{{ $imprint->name }}">
                                @if ($logo)
                                    <img class="brand-logo logo-day" src="{{ $logo }}" alt="{{ $imprint->name }}" style="height: {{ $logoH }}px" loading="lazy" decoding="async">
                                    @if ($logoDark = $imprint->getFirstMediaUrl('logo_dark'))
                                        <img class="brand-logo logo-night" src="{{ $logoDark }}" alt="" aria-hidden="true" style="height: {{ $logoH }}px" loading="lazy" decoding="async">
                                    @endif
                                @else
                                    <i aria-hidden="true"></i>{{ $imprint->name }}
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="colo">
            <nav aria-label="{{ __('site.footer.legal') }}">
                <a href="{{ lroute('privacy') }}">{{ __('site.privacy') }}</a>
                <a href="{{ lroute('cookies') }}">{{ __('site.cookie_policy') }}</a>
            </nav>
            <x-monogram :text="setting('general.monogram', 'YC')" class="colo-mark" />
            <span class="colo-copy">© {{ now()->year }} {{ $siteName }} · {{ __('site.footer.rights') }}</span>
        </div>
    </div>
</footer>
