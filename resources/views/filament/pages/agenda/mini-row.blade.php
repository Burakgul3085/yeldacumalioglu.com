{{-- Yan sütundaki Bugün / Yaklaşanlar satırı --}}
@php($e = $o->entry)
<div wire:key="s-{{ $withDate ? 'u' : 't' }}-{{ $o->key() }}" @class(['yc-ag-mini-row', 'is-done' => $o->isDone()]) style="--c: {{ $e->hex() }}">
    @unless ($withDate)
        <button type="button" role="checkbox" aria-checked="{{ $o->isDone() ? 'true' : 'false' }}" class="yc-ag-check is-sm"
            wire:click="toggleDone({{ $e->id }}, '{{ $o->date->toDateString() }}')" title="Tamamlandı">
            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    @else
        <span class="yc-ag-mini-dot" aria-hidden="true"></span>
    @endunless
    <button type="button" class="yc-ag-mini-body" wire:click="mountAction('editEntry', {{ \Illuminate\Support\Js::from(['id' => $e->id]) }})">
        <span class="yc-ag-mini-when">
            @if ($withDate){{ $o->date->isSameDay(now()->addDay()) ? 'Yarın' : $o->date->locale('tr')->translatedFormat('j M D') }}@if (! $o->isAllDay()) · @endif @endif{{ $o->isAllDay() ? ($withDate ? '' : 'Tüm gün') : $o->startsAt()->format('H.i') }}
        </span>
        <span class="yc-ag-mini-title">{{ $e->title }}</span>
    </button>
</div>
