@php
    $limit = (int) ($data['limit'] ?? 3) ?: 3;
    $events = \App\Models\Event::published()->upcoming()->limit($limit)->get();
    if ($events->isEmpty()) {
        $events = \App\Models\Event::published()->past()->limit($limit)->get();
    }
    $featured = $events->first();
    $others = $events->slice(1)->values();
    // takvimde öne çıkan etkinliğin ayı; o ayın bütün yayımlanmış etkinlikleri işaretlenir
    $month = $featured?->starts_at->copy()->startOfMonth();
    $marks = $featured
        ? \App\Models\Event::published()->whereBetween('starts_at', [$month, $month->copy()->endOfMonth()])->get()
            ->mapWithKeys(fn ($e) => [$e->starts_at->day => $e->t('title')])->all()
        : [];
    $label = tr($data['button'] ?? null);
@endphp
@if ($featured)
    {{-- Ana sayfa: etkinlikler — yaldız çerçeveli bir davetiye, yanında ayın takvimi ve ajandanın geri kalanı --}}
    <section class="section tight evs" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />

            <div class="evs-grid">
                <x-event-invite :event="$featured" :href="lroute('events.show', $featured->slug)" />

                <aside class="evs-side">
                    <x-event-calendar :month="$month" :marks="$marks" />
                    <div class="evs-agenda fade">
                        <span class="label label-gold">{{ __('site.ev_agenda') }}</span>
                        @if ($others->isNotEmpty())
                            <ol>
                                @foreach ($others as $o)
                                    <li>
                                        <a href="{{ lroute('events.show', $o->slug) }}">
                                            <span class="evs-d"><b>{{ $o->starts_at->format('d') }}</b>{{ $o->starts_at->translatedFormat('M') }}</span>
                                            <span class="evs-t"><small>{{ $o->typeLabel() }}</small>{{ $o->t('title') }}</span>
                                            <span class="evs-a" aria-hidden="true">→</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p>{{ __('site.ev_agenda_empty') }}</p>
                        @endif
                    </div>
                </aside>
            </div>

            @if (filled($label))
                <div class="ha-foot fade">
                    <span class="ha-foot-line" aria-hidden="true"></span>
                    <a href="{{ lroute('events.index') }}" class="btn">{{ $label }} <x-arrow /></a>
                    <span class="ha-foot-line" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    </section>
@endif
