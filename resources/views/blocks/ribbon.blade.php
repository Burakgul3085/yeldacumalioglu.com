@php
    $custom = ($data['source'] ?? 'imprints') === 'custom';
    $display = $data['display'] ?? 'logo';           // logo | name | both
    $speed = ['slow' => 28, 'normal' => 42, 'fast' => 64][$data['speed'] ?? 'normal'] ?? 42;
    $items = $custom
        ? collect($data['items'] ?? [])->map(fn ($i) => is_array($i) ? ($i['text'] ?? '') : $i)->filter()->values()
        : \App\Models\Imprint::active()->with('media')->get();
@endphp
@if ($items->isNotEmpty())
    @if ($custom)
        <div class="ribbon" @if ($anchor) id="{{ $anchor }}" @endif aria-hidden="true">
            <div class="track">
                @foreach ($items as $text)
                    <span>{{ $text }}</span><em>✦</em>
                @endforeach
            </div>
        </div>
    @else
        <nav class="ribbon ribbon-logos" data-ribbon data-speed="{{ $speed }}" aria-label="{{ __('site.imprints') }}" @if ($anchor) id="{{ $anchor }}" @endif>
            <div class="track" data-track>
                @foreach ($items as $imprint)
                    @php
                        $logo = $display !== 'name' ? $imprint->getFirstMediaUrl('logo') : null;
                        $logoDark = $logo ? $imprint->getFirstMediaUrl('logo_dark') : null;
                        $h = $logo ? logo_height($imprint->getFirstMedia('logo'), 54, 30, 66) : 0;
                    @endphp
                    <a class="rb-item" href="{{ lroute('imprints.show', $imprint->slug) }}" title="{{ $imprint->name }}">
                        @if ($logo)
                            <span class="rb-logo" style="--h: {{ $h }}px">
                                <img class="brand-logo logo-day" src="{{ $logo }}" alt="{{ $imprint->name }}" loading="lazy" decoding="async">
                                @if ($logoDark)
                                    <img class="brand-logo logo-night" src="{{ $logoDark }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                                @endif
                            </span>
                        @endif
                        @if (! $logo || $display === 'both')
                            <span class="rb-name">{{ $imprint->name }}</span>
                        @endif
                    </a>
                    <em aria-hidden="true">✦</em>
                @endforeach
            </div>
        </nav>
    @endif
@endif
