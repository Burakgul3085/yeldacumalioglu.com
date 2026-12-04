@php
    $limit = (int) ($data['limit'] ?? 3) ?: 3;
    $events = \App\Models\Event::published()->upcoming()->limit($limit)->get();
    $isPast = false;
    if ($events->isEmpty()) {
        $events = \App\Models\Event::published()->past()->limit($limit)->get();
        $isPast = true;
    }
    $today = now()->startOfDay();
@endphp
@if ($events->isNotEmpty())
    <section class="section tight events-sec" @if ($anchor) id="{{ $anchor }}" @endif>
        <div class="wrap">
            <x-sec-head :heading="tr($data['heading'] ?? null)" :number="$number" />
            <div class="ev-list fade">
                @foreach ($events as $e)
                    @php
                        $start = $e->starts_at;
                        $days = (int) $today->diffInDays($start->copy()->startOfDay(), false);
                        $when = $days < 0 ? __('site.ev_done') : ($days === 0 ? __('site.ev_today') : ($days === 1 ? __('site.ev_tomorrow') : __('site.ev_days', ['count' => $days])));
                        $time = $start->format('H:i') !== '00:00' ? $start->format('H:i') : null;
                        $place = collect([$e->venue, $e->city])->filter()->join(' · ');
                        $desc = $e->t('description');
                    @endphp
                    <a href="{{ lroute('events.show', $e->slug) }}" @class(['ev-ticket', 'is-past' => $days < 0, 'is-soon' => $days >= 0 && $days <= 7]) style="--i: {{ $loop->index }}">
                        <span class="ev-stub">
                            <span class="ev-wd">{{ $start->translatedFormat('l') }}</span>
                            <b class="ev-day">{{ $start->format('d') }}</b>
                            <span class="ev-my">{{ $start->translatedFormat('F Y') }}</span>
                        </span>
                        <span class="ev-perf" aria-hidden="true"></span>
                        <span class="ev-body">
                            <span class="ev-type">{{ $e->typeLabel() }}</span>
                            <h3 class="ev-title">{{ $e->t('title') }}</h3>
                            @if ($place || $time)
                                <span class="ev-where">
                                    @if ($place)
                                        <span><svg viewBox="0 0 12 16" fill="none" stroke="currentColor" aria-hidden="true"><path d="M6 15s5-5.2 5-9A5 5 0 0 0 1 6c0 3.8 5 9 5 9Z"/><circle cx="6" cy="6" r="1.8"/></svg>{{ $place }}</span>
                                    @endif
                                    @if ($time)
                                        <span><svg viewBox="0 0 14 14" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="7" cy="7" r="6"/><path d="M7 3.6V7l2.2 1.4"/></svg>{{ $time }}</span>
                                    @endif
                                </span>
                            @endif
                            @if (filled($desc))
                                <span class="ev-desc">{{ \Illuminate\Support\Str::limit(strip_tags($desc), 150) }}</span>
                            @endif
                        </span>
                        <span class="ev-side">
                            <span class="ev-when">{{ $when }}</span>
                            <span class="ev-go">{{ __('site.ev_details') }} <x-arrow /></span>
                        </span>
                    </a>
                @endforeach
            </div>
            @if (filled($label = tr($data['button'] ?? null)))
                <a href="{{ lroute('events.index') }}" class="btn">{{ $label }} <x-arrow /></a>
            @endif
        </div>
    </section>
@endif
