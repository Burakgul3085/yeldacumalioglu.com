<a href="{{ lroute('events.show', $e->slug) }}" class="event-row">
    <div class="event-date">
        <b>{{ $e->starts_at->format('d') }}</b>
        <span>{{ $e->starts_at->translatedFormat('M Y') }}</span>
    </div>
    <div>
        <span class="label label-gold">{{ $e->typeLabel() }}</span>
        <h3>{{ $e->t('title') }}</h3>
        <span class="label">{{ collect([$e->venue, $e->city])->filter()->join(' · ') }}</span>
    </div>
    <x-arrow style="width:26px;color:var(--gold)" />
</a>
