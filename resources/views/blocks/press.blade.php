@php
    $items = \App\Models\PressItem::published()->with('media')->orderByDesc('is_featured')->orderByDesc('published_on')->limit((int) ($data['limit'] ?? 4) ?: 4)->get();
    $lead = $items->first();
    $rest = $items->slice(1)->values();
@endphp
@if ($items->isNotEmpty())
    <section class="section tight press-sec" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div @class(['press-front', 'fade', 'solo' => $rest->isEmpty()])>
                @php $tag = $lead->url ? 'a' : 'div'; $clip = $lead->getFirstMediaUrl('clipping'); @endphp
                <{{ $tag }} class="pf-lead" @if ($lead->url) href="{{ $lead->url }}" target="_blank" rel="noopener" @endif>
                    <span class="pf-plate">
                        <span class="pf-date">{{ $lead->published_on?->translatedFormat('F Y') }}</span>
                        <b class="pf-outlet">{{ $lead->outlet }}</b>
                        <span class="pf-type">{{ $lead->typeLabel() }}</span>
                    </span>
                    @if ($clip)
                        <span class="pf-clip"><img src="{{ $clip }}" alt="" loading="lazy" decoding="async"></span>
                    @endif
                    <h3 class="pf-title">{{ $lead->t('title') }}</h3>
                    @if ($q = $lead->t('quote'))
                        <blockquote class="pf-quote"><span aria-hidden="true">“</span>{{ $q }}</blockquote>
                    @elseif ($ex = $lead->t('excerpt'))
                        <p class="pf-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($ex), 180) }}</p>
                    @endif
                    <span class="pf-foot">
                        @if ($lead->author)<span class="pf-by">{{ $lead->author }}</span>@endif
                        @if ($lead->url)<span class="pf-go">{{ __('site.press_read') }} <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10 10 2M4 2h6v6"/></svg></span>@endif
                    </span>
                </{{ $tag }}>
                @if ($rest->isNotEmpty())
                    <div class="pf-briefs">
                        @foreach ($rest as $p)
                            @php $t = $p->url ? 'a' : 'div'; @endphp
                            <{{ $t }} class="pf-brief" style="--i: {{ $loop->index }}" @if ($p->url) href="{{ $p->url }}" target="_blank" rel="noopener" @endif>
                                <span class="pf-meta"><span class="pf-date">{{ $p->published_on?->translatedFormat('M Y') }}</span><span class="pf-outlet-s">{{ $p->outlet }} · {{ $p->typeLabel() }}</span></span>
                                <h4>{{ $p->t('title') }}</h4>
                                <span class="pf-foot">
                                    @if ($p->author)<span class="pf-by">{{ $p->author }}</span>@endif
                                    @if ($p->url)<svg class="pf-arrow" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="M2 10 10 2M4 2h6v6"/></svg>@endif
                                </span>
                            </{{ $t }}>
                        @endforeach
                    </div>
                @endif
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('press.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
