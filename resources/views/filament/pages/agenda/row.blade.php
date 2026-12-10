{{-- Gün görünümü ve telefondaki ay listesi: tam kayıt satırı --}}
@php($e = $o->entry)
<article wire:key="r-{{ $o->key() }}" @class(['yc-ag-row', 'is-done' => $o->isDone(), 'is-compact' => $compact]) style="--c: {{ $e->hex() }}">
    <button type="button" role="checkbox" aria-checked="{{ $o->isDone() ? 'true' : 'false' }}" class="yc-ag-check"
        wire:click="toggleDone({{ $e->id }}, '{{ $o->date->toDateString() }}')"
        title="{{ $o->isDone() ? 'Tamamlanmadı olarak işaretle' : 'Tamamlandı olarak işaretle' }}">
        <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <div class="yc-ag-row-time">
        @if ($o->isAllDay())
            <span class="yc-ag-row-start">Tüm gün</span>
        @else
            <span class="yc-ag-row-start">{{ $o->startsAt()->format('H.i') }}</span>
            @if ($o->endsAt())<span class="yc-ag-row-end">{{ $o->endsAt()->format('H.i') }}</span>@endif
        @endif
    </div>
    <button type="button" class="yc-ag-row-body" wire:click="mountAction('editEntry', {{ \Illuminate\Support\Js::from(['id' => $e->id]) }})">
        <span class="yc-ag-row-title">{{ $e->title }}</span>
        @if (! $compact && $e->notesHtml() !== '')
            <span class="yc-ag-row-notes">{!! $e->notesHtml() !!}</span>
        @elseif ($compact && $e->notesText() !== '')
            <span class="yc-ag-row-snippet">{{ \Illuminate\Support\Str::limit($e->notesText(), 90) }}</span>
        @endif
        @if ($e->isRepeating() || $e->activeReminders())
            <span class="yc-ag-row-meta">
                @if ($e->isRepeating())<span class="yc-ag-tag"><x-filament::icon icon="heroicon-m-arrow-path" class="yc-ag-tag-ico" />{{ \App\Models\AgendaEntry::REPEATS[$e->repeat] }}</span>@endif
                @if ($e->activeReminders())<span class="yc-ag-tag"><x-filament::icon icon="heroicon-m-bell" class="yc-ag-tag-ico" />{{ collect($e->activeReminders())->map(fn ($k) => ($e->isAllDay() ? \App\Models\AgendaEntry::ALLDAY_REMINDERS : \App\Models\AgendaEntry::TIMED_REMINDERS)[$k])->implode(', ') }}</span>@endif
            </span>
        @endif
    </button>
</article>
