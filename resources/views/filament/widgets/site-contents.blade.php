{{-- Panel ana sayfası: sitenin içindekileri — her bölüm, yönetildiği ekranlar ve sitedeki sayfası --}}
<x-filament-widgets::widget class="yc-toc-widget">
    @if (count($cards))
        <section class="yc-toc" aria-labelledby="yc-toc-title">
            <header class="yc-toc-head">
                <span class="yc-toc-kicker">İçindekiler</span>
                <h2 id="yc-toc-title" class="yc-toc-title">Sitenin her sayfası, <em>yönetildiği yerle</em> birlikte.</h2>
                <p class="yc-toc-lede">Numaralar sitenin alt bilgisindeki içindekilerle aynıdır. Bir bölümü değiştirmek için altındaki düğmeye, sitede nasıl göründüğüne bakmak için “Sitede gör”e tıklayın.</p>
            </header>

            <ol class="yc-toc-grid">
                @foreach ($cards as $card)
                    <li class="yc-toc-card">
                        <div class="yc-toc-top">
                            <span class="yc-toc-num" aria-hidden="true">{{ $card['number'] ?? '✦' }}</span>
                            <h3 class="yc-toc-name">{{ $card['title'] }}</h3>
                            @if ($card['site'])
                                <a class="yc-toc-site" href="{{ $card['site'] }}" target="_blank" rel="noopener" title="{{ $card['title'] }} sayfasını sitede yeni sekmede aç">
                                    Sitede gör
                                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="yc-toc-ico" />
                                </a>
                            @endif
                            @if ($card['meta'] !== '')
                                <span class="yc-toc-meta">
                                    @foreach (explode(' · ', $card['meta']) as $part)<span>{{ $part }}</span>@endforeach
                                </span>
                            @endif
                        </div>
                        <p class="yc-toc-hint">{{ $card['hint'] }}</p>
                        <ul class="yc-toc-links">
                            @foreach ($card['links'] as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" wire:navigate class="yc-toc-link">
                                        <x-filament::icon :icon="$link['icon']" class="yc-toc-ico" />
                                        <span>{{ $link['label'] }}</span>
                                        @if ($link['badge'])<b class="yc-toc-badge">{{ $link['badge'] }}</b>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
</x-filament-widgets::widget>
