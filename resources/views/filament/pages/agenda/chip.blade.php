{{-- Ay ve hafta (tüm gün) görünümündeki kısa kayıt şeridi --}}
<button type="button" wire:key="c-{{ $o->key() }}" @class(['yc-ag-chip', 'is-allday' => $o->isAllDay(), 'is-done' => $o->isDone()])
    style="--c: {{ $o->entry->hex() }}"
    wire:click="mountAction('editEntry', {{ \Illuminate\Support\Js::from(['id' => $o->entry->id]) }})"
    title="{{ $o->timeLabel() }} · {{ $o->entry->title }}"
    @unless ($o->entry->isRepeating()) draggable="true" x-on:dragstart="drag($event, {{ $o->entry->id }})" x-on:dragend="end()" @endunless>
    @unless ($o->isAllDay())<span class="yc-ag-chip-time">{{ $o->startsAt()->format('H.i') }}</span>@endunless
    <span class="yc-ag-chip-title">{{ $o->entry->title }}</span>
    @if ($o->entry->isRepeating())<x-filament::icon icon="heroicon-m-arrow-path" class="yc-ag-chip-ico" />@endif
</button>
