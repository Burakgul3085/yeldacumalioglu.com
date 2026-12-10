@php
    $motto = tr(setting('footer.motto')) ?: __('site.footer.motto');
    $sealText = tr(setting('footer.seal')) ?: __('site.footer.seal', ['name' => mb_strtoupper($siteName, 'UTF-8')]);
    // dairede başa dönerken yazı birbirine yapışmasın: sonda ayraç yoksa eklenir (panelde kimse ayraç yazmak zorunda değil)
    $sealText = rtrim($sealText);
    if (! str_ends_with($sealText, '·')) {
        $sealText .= ' ·';
    }
    $sealText .= ' ';
    $phone = setting('contact.phone');
    $address = tr(setting('contact.address'));
    $email = setting('contact.email');
    // siteyi tasarlayan ve geliştiren
    $credit = ['name' => 'Burak Gül', 'email' => 'burakgul3085@gmail.com', 'linkedin' => 'https://www.linkedin.com/in/burakgul1006/'];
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

        {{-- Kolofon: açık kitabın iki sayfası — solda ulaşın (bülten + doğrudan iletişim), sağda içindekiler --}}
        @php
            // üst menü + alt menü tek içindekiler; iletişim en sona, tekrar yok (panel ana sayfası da aynı listeyi kullanır)
            $tocItems = \App\Models\MenuItem::toc();
            // basın talepleri: iletişim formu "Basın" konusu seçili açılır
            $pressTopic = collect(setting("contact.topics", []))->firstWhere("key", "basin");
            $romans = \App\Models\MenuItem::ROMANS;
            $socialLinks = collect($socials)->filter(fn ($s) => ! empty($s['url']))->values();
        @endphp
        <div class="fx">
            <div class="fx-page fx-left">
                <div class="foot-news">
                    <span class="label">{{ __('site.newsletter.label') }}</span>
                    <h3>{{ emphasis(tr(setting('contact.newsletter_heading')) ?: __('site.newsletter.heading')) }}</h3>
                    @if (session('subscribed'))
                        <p class="serif done">{{ session('subscribed') === 'pending' ? __('site.newsletter.pending') : __('site.newsletter.done') }}</p>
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

                @if ($email || $phone || $pressTopic)
                    <address class="fx-reach">
                        <p class="fx-line">{{ emphasis(__('site.footer.direct_line')) }}</p>
                        @if ($email)
                            <a class="fx-contact" href="mailto:{{ $email }}">
                                <x-social-icon platform="mail" />
                                <span><small class="label">{{ __('site.footer.mail') }}</small>{{ $email }}</span>
                            </a>
                        @endif
                        @if ($phone)
                            <a class="fx-contact" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">
                                <x-social-icon platform="phone" />
                                <span><small class="label">{{ __('site.footer.call') }}</small>{{ $phone }}</span>
                            </a>
                        @endif
                        @if ($pressTopic)
                            <a class="fx-contact" href="{{ lroute('contact') }}?konu=basin#form">
                                <x-social-icon platform="press" />
                                <span><small class="label">{{ __('site.footer.press') }}</small>{{ tr($pressTopic['label']) }}</span>
                            </a>
                        @endif
                        @if ($address)
                            <a class="fx-addr" href="{{ lroute('contact') }}#harita">{!! nl2br(e($address)) !!}</a>
                        @endif
                    </address>
                @endif
            </div>

            <span class="fx-spine" aria-hidden="true"><i>✦</i></span>

            <div class="fx-page fx-right">
                <nav class="fx-toc" aria-label="{{ __('site.footer.toc') }}">
                    <span class="label">{{ __('site.footer.toc') }}</span>
                    <ol style="--rows: {{ max(1, (int) ceil($tocItems->count() / 2)) }}">
                        @foreach ($tocItems as $item)
                            <li><a href="{{ $item->href() }}" @if ($item->new_tab) target="_blank" rel="noopener" @endif><i>{{ $romans[$loop->index] ?? $loop->iteration }}</i><span>{{ $item->t('label') }}</span></a></li>
                        @endforeach
                    </ol>
                </nav>

                @if ($socialLinks->isNotEmpty())
                    <div class="fx-follow">
                        <span class="label">{{ __('site.follow') }}</span>
                        <ul>
                            @foreach ($socialLinks as $s)
                                <li>
                                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener me" title="{{ ($s['handle'] ?? null) ?: social_handle($s['url']) }}">
                                        <x-social-icon :platform="$s['platform'] ?? 'web'" />
                                        <span>{{ ($s['label'] ?? null) ?: \Illuminate\Support\Str::headline($s['platform'] ?? 'web') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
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

        {{-- Tasarım ve yazılım imzası --}}
        <p class="credit">
            <span class="credit-role">{{ __('site.footer.credit_role') }}</span>
            <a class="credit-name" href="{{ $credit['linkedin'] }}" target="_blank" rel="noopener">{{ $credit['name'] }}</a>
            <span class="credit-links">
                <a href="{{ $credit['linkedin'] }}" target="_blank" rel="noopener" aria-label="{{ $credit['name'] }} · LinkedIn"><x-social-icon platform="linkedin" /></a>
                <a href="mailto:{{ $credit['email'] }}" aria-label="{{ $credit['name'] }} · {{ __('site.footer.mail') }}"><x-social-icon platform="mail" /></a>
            </span>
        </p>
    </div>
</footer>
