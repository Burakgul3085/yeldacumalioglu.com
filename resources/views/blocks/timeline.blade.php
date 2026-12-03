@php $entries = \App\Models\TimelineEntry::active()->limit((int) ($data['limit'] ?? 5) ?: 5)->get(); @endphp
@if ($entries->isNotEmpty())
    <section class="section tight" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="story fade" style="--cols: {{ min(5, $entries->count()) }}">
                @foreach ($entries as $e)
                    <div class="chapter">
                        <span class="rn">{{ roman($loop->iteration, true) }}.</span>
                        <div class="yr">{{ $e->t('period') }}</div>
                        <h4>{{ $e->t('title') }}</h4>
                        <p>{{ $e->t('body') }}</p>
                    </div>
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('about') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
