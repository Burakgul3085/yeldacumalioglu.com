@php
    use App\Filament\Pages\Agenda;
    use App\Models\AgendaEntry;
    use App\Support\Agenda\Calendar;
    use Illuminate\Support\Js;

    $today = $this->today();
    $cursor = $this->cursor();
    [$from, $to] = $this->range();
    $byDay = $this->occurrencesByDay();
    $searching = mb_strlen(trim($search)) >= 2;
@endphp

<x-filament-panels::page>
    <div class="yc-ag" x-data="window.ycAgenda($wire)">
        <div class="yc-ag-layout">
            {{-- ===================== ANA ALAN ===================== --}}
            <section class="yc-ag-main" aria-label="Takvim">
                <header class="yc-ag-bar">
                    <div class="yc-ag-nav">
                        <button type="button" class="yc-ag-iconbtn" wire:click="step(-1)" aria-label="Önceki" title="Önceki">
                            <x-filament::icon icon="heroicon-m-chevron-left" class="yc-ag-ico" />
                        </button>
                        <button type="button" class="yc-ag-todaybtn" wire:click="goToday">Bugün</button>
                        <button type="button" class="yc-ag-iconbtn" wire:click="step(1)" aria-label="Sonraki" title="Sonraki">
                            <x-filament::icon icon="heroicon-m-chevron-right" class="yc-ag-ico" />
                        </button>
                    </div>
                    <h2 class="yc-ag-period">{{ $this->periodTitle() }}</h2>
                    <div class="yc-ag-modes" role="tablist" aria-label="Görünüm">
                        @foreach (Agenda::VIEWS as $key => $label)
                            <button type="button" role="tab" aria-selected="{{ $mode === $key ? 'true' : 'false' }}"
                                @class(['yc-ag-mode', 'is-on' => $mode === $key]) wire:click="setMode('{{ $key }}')">{{ $label }}</button>
                        @endforeach
                    </div>
                </header>

                <div class="yc-ag-stage" wire:loading.class="is-busy" wire:target="step,goToday,setMode,goTo">
                @if ($searching)
                    {{-- ---------- ARAMA ---------- --}}
                    @php($results = $this->searchResults())
                    <div class="yc-ag-search-head">
                        <p class="yc-ag-kicker">Arama</p>
                        <p class="yc-ag-search-title">«{{ trim($search) }}» için {{ $results->count() }} kayıt</p>
                        <button type="button" class="yc-ag-link" wire:click="$set('search', '')">Aramayı temizle</button>
                    </div>
                    @forelse ($results as $entry)
                        @php($next = Calendar::dates($entry, $today, $today->addDays(400))[0] ?? \Carbon\CarbonImmutable::parse($entry->starts_on->toDateString()))
                        <button type="button" class="yc-ag-result" style="--c: {{ $entry->hex() }}"
                            wire:click="goTo('{{ $next->toDateString() }}', 'day'); $set('search', '')">
                            <span class="yc-ag-result-date">
                                <span class="yc-ag-result-day">{{ $next->day }}</span>
                                <span class="yc-ag-result-month">{{ $next->locale('tr')->translatedFormat('M Y') }}</span>
                            </span>
                            <span class="yc-ag-result-body">
                                <span class="yc-ag-result-title">{{ $entry->title }}</span>
                                @if ($entry->notesText() !== '')
                                    <span class="yc-ag-result-text">{{ \Illuminate\Support\Str::limit($entry->notesText(), 140) }}</span>
                                @endif
                            </span>
                            @if ($entry->isRepeating())
                                <span class="yc-ag-tag">{{ AgendaEntry::REPEATS[$entry->repeat] }}</span>
                            @endif
                        </button>
                    @empty
                        <div class="yc-ag-empty">
                            <p class="yc-ag-empty-title">Bulunamadı</p>
                            <p class="yc-ag-empty-text">Başlıkta ya da notlarda bu kelime geçmiyor.</p>
                        </div>
                    @endforelse

                @elseif ($mode === 'month')
                    {{-- ---------- AY ---------- --}}
                    <div class="yc-ag-month">
                        <div class="yc-ag-weekdays" aria-hidden="true">
                            @for ($d = $from; $d->lessThanOrEqualTo($from->addDays(6)); $d = $d->addDay())
                                <span @class(['is-weekend' => $d->isWeekend()])>{{ $d->locale('tr')->translatedFormat('D') }}</span>
                            @endfor
                        </div>
                        <div class="yc-ag-grid">
                            @for ($d = $from; $d->lessThanOrEqualTo($to); $d = $d->addDay())
                                @php($key = $d->toDateString())
                                @php($items = $byDay->get($key, collect()))
                                <div wire:key="m-{{ $key }}" @class(['yc-ag-cell', 'is-out' => $d->month !== $cursor->month, 'is-today' => $d->isSameDay($today), 'is-weekend' => $d->isWeekend(), 'is-past' => $d->lessThan($today)])
                                    x-on:dragover.prevent="over($event)" x-on:dragleave="leave($event)" x-on:drop.prevent="drop($event, '{{ $key }}')">
                                    <button type="button" class="yc-ag-cell-add" wire:click="mountAction('createEntry', {{ Js::from(['date' => $key]) }})"
                                        aria-label="{{ $d->locale('tr')->translatedFormat('j F') }} gününe kayıt ekle"></button>
                                    <button type="button" class="yc-ag-daynum" wire:click="goTo('{{ $key }}', 'day')"
                                        title="{{ $d->locale('tr')->translatedFormat('j F l') }} gününü aç">{{ $d->day }}</button>
                                    <span class="yc-ag-plus" aria-hidden="true">+</span>
                                    <div class="yc-ag-chips">
                                        @foreach ($items->take(3) as $o)
                                            @include('filament.pages.agenda.chip', ['o' => $o])
                                        @endforeach
                                        @if ($items->count() > 3)
                                            <button type="button" class="yc-ag-more" wire:click="goTo('{{ $key }}', 'day')">+{{ $items->count() - 3 }} kayıt daha</button>
                                        @endif
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- telefonda ay görünümü liste olur --}}
                    <div class="yc-ag-mlist">
                        @php($monthDays = $byDay->filter(fn ($v, $k) => substr($k, 0, 7) === $cursor->format('Y-m')))
                        @forelse ($monthDays as $key => $items)
                            @php($d = \Carbon\CarbonImmutable::parse($key))
                            <div class="yc-ag-mlist-day">
                                <button type="button" @class(['yc-ag-mlist-date', 'is-today' => $d->isSameDay($today)]) wire:click="goTo('{{ $key }}', 'day')">
                                    <span class="yc-ag-mlist-num">{{ $d->day }}</span>
                                    <span class="yc-ag-mlist-wd">{{ $d->locale('tr')->translatedFormat('D') }}</span>
                                </button>
                                <div class="yc-ag-mlist-items">
                                    @foreach ($items as $o)
                                        @include('filament.pages.agenda.row', ['o' => $o, 'compact' => true])
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            @include('filament.pages.agenda.empty', ['text' => 'Bu ay için henüz kayıt yok.', 'date' => $cursor->toDateString()])
                        @endforelse
                    </div>

                @elseif ($mode === 'week')
                    {{-- ---------- HAFTA ---------- --}}
                    @php($hourH = 52)
                    <div class="yc-ag-week" style="--hour: {{ $hourH }}px">
                        <div class="yc-ag-week-head">
                            <span class="yc-ag-gutter"></span>
                            @for ($d = $from; $d->lessThanOrEqualTo($to); $d = $d->addDay())
                                <button type="button" wire:key="wh-{{ $d->toDateString() }}" @class(['yc-ag-week-day', 'is-today' => $d->isSameDay($today), 'is-weekend' => $d->isWeekend()]) wire:click="goTo('{{ $d->toDateString() }}', 'day')">
                                    <span class="yc-ag-week-wd">{{ $d->locale('tr')->translatedFormat('D') }}</span>
                                    <span class="yc-ag-week-num">{{ $d->day }}</span>
                                </button>
                            @endfor
                        </div>
                        <div class="yc-ag-allday">
                            <span class="yc-ag-gutter yc-ag-allday-label">Tüm gün</span>
                            @for ($d = $from; $d->lessThanOrEqualTo($to); $d = $d->addDay())
                                @php($key = $d->toDateString())
                                <div wire:key="wa-{{ $key }}" class="yc-ag-allday-cell" x-on:dragover.prevent="over($event)" x-on:dragleave="leave($event)" x-on:drop.prevent="drop($event, '{{ $key }}')">
                                    <button type="button" class="yc-ag-cell-add" wire:click="mountAction('createEntry', {{ Js::from(['date' => $key]) }})" aria-label="{{ $d->locale('tr')->translatedFormat('j F') }}: tüm gün kayıt ekle"></button>
                                    @foreach ($byDay->get($key, collect())->filter->isAllDay() as $o)
                                        @include('filament.pages.agenda.chip', ['o' => $o])
                                    @endforeach
                                </div>
                            @endfor
                        </div>
                        <div class="yc-ag-week-scroll" x-init="$el.scrollTop = {{ 7 * $hourH }}">
                            <div class="yc-ag-week-body">
                                <div class="yc-ag-gutter yc-ag-hours" aria-hidden="true">
                                    @for ($h = 1; $h < 24; $h++)
                                        <span style="top: {{ $h * $hourH }}px">{{ sprintf('%02d.00', $h) }}</span>
                                    @endfor
                                </div>
                                @for ($d = $from; $d->lessThanOrEqualTo($to); $d = $d->addDay())
                                    @php($key = $d->toDateString())
                                    <div wire:key="wc-{{ $key }}" @class(['yc-ag-col', 'is-today' => $d->isSameDay($today), 'is-weekend' => $d->isWeekend()])>
                                        @for ($h = 0; $h < 24; $h++)
                                            <button type="button" class="yc-ag-slot" wire:click="mountAction('createEntry', {{ Js::from(['date' => $key, 'hour' => $h]) }})"
                                                x-on:dragover.prevent="over($event)" x-on:dragleave="leave($event)" x-on:drop.prevent="drop($event, '{{ $key }}', {{ $h }})"
                                                aria-label="{{ $d->locale('tr')->translatedFormat('j F') }} {{ sprintf('%02d.00', $h) }}: kayıt ekle"></button>
                                        @endfor
                                        @foreach (Agenda::layoutDay($byDay->get($key, collect()), $hourH) as $box)
                                            @php($o = $box['o'])
                                            <button type="button" wire:key="wb-{{ $o->key() }}" @class(['yc-ag-event', 'is-done' => $o->isDone(), 'is-short' => $box['height'] < 40])
                                                style="--c: {{ $o->entry->hex() }}; top: {{ $box['top'] }}px; height: {{ $box['height'] }}px; left: calc({{ $box['lane'] }} * 100% / {{ $box['lanes'] }} + 2px); width: calc(100% / {{ $box['lanes'] }} - 4px);"
                                                title="{{ $o->timeLabel() }} · {{ $o->entry->title }}"
                                                wire:click="mountAction('editEntry', {{ Js::from(['id' => $o->entry->id]) }})"
                                                @unless ($o->entry->isRepeating()) draggable="true" x-on:dragstart="drag($event, {{ $o->entry->id }})" x-on:dragend="end()" @endunless>
                                                <span class="yc-ag-event-time">{{ $o->startsAt()->format('H.i') }}</span>
                                                <span class="yc-ag-event-title">{{ $o->entry->title }}</span>
                                            </button>
                                        @endforeach
                                        @if ($d->isSameDay($today))
                                            <span class="yc-ag-now" x-data="window.ycAgendaNow({{ now()->hour * 60 + now()->minute }}, {{ $hourH }})" x-bind:style="`top: ${top}px`" style="top: {{ (now()->hour * 60 + now()->minute) / 60 * $hourH }}px" aria-hidden="true"></span>
                                        @endif
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>

                @else
                    {{-- ---------- GÜN ---------- --}}
                    @php($items = $byDay->get($cursor->toDateString(), collect()))
                    <div class="yc-ag-day">
                        <div class="yc-ag-day-head">
                            <span @class(['yc-ag-day-num', 'is-today' => $cursor->isSameDay($today)])>{{ $cursor->day }}</span>
                            <span class="yc-ag-day-meta">
                                <span class="yc-ag-day-wd">{{ $cursor->locale('tr')->translatedFormat('l') }}</span>
                                <span class="yc-ag-day-my">{{ $cursor->locale('tr')->translatedFormat('F Y') }}@if ($cursor->isSameDay($today)) · <em>bugün</em>@elseif ($cursor->isSameDay($today->addDay())) · <em>yarın</em>@endif</span>
                            </span>
                            <x-filament::button size="sm" icon="heroicon-m-plus" class="yc-ag-day-add" wire:click="mountAction('createEntry', {{ Js::from(['date' => $cursor->toDateString()]) }})">Bu güne ekle</x-filament::button>
                        </div>
                        @forelse ($items as $o)
                            @include('filament.pages.agenda.row', ['o' => $o, 'compact' => false])
                        @empty
                            @include('filament.pages.agenda.empty', ['text' => 'Bu gün için kayıt yok. Bir not, randevu ya da yapılacak iş ekleyebilirsiniz.', 'date' => $cursor->toDateString()])
                        @endforelse
                    </div>
                @endif
                </div>
            </section>

            {{-- ===================== YAN SÜTUN ===================== --}}
            <aside class="yc-ag-side" aria-label="Özet">
                <label class="yc-ag-searchbox">
                    <x-filament::icon icon="heroicon-m-magnifying-glass" class="yc-ag-ico" />
                    <input type="search" wire:model.live.debounce.350ms="search" placeholder="Ajandada ara…" aria-label="Ajandada ara" autocomplete="off">
                </label>

                {{-- küçük takvim --}}
                <div class="yc-ag-card">
                    <div class="yc-ag-mini-head">
                        <button type="button" class="yc-ag-iconbtn is-sm" wire:click="goTo('{{ $cursor->startOfMonth()->subMonthNoOverflow()->toDateString() }}')" aria-label="Önceki ay">
                            <x-filament::icon icon="heroicon-m-chevron-left" class="yc-ag-ico" />
                        </button>
                        <span class="yc-ag-minical-title">{{ $cursor->locale('tr')->translatedFormat('F Y') }}</span>
                        <button type="button" class="yc-ag-iconbtn is-sm" wire:click="goTo('{{ $cursor->startOfMonth()->addMonthNoOverflow()->toDateString() }}')" aria-label="Sonraki ay">
                            <x-filament::icon icon="heroicon-m-chevron-right" class="yc-ag-ico" />
                        </button>
                    </div>
                    <div class="yc-ag-mini">
                        @foreach (['Pt', 'Sa', 'Ça', 'Pe', 'Cu', 'Ct', 'Pa'] as $wd)
                            <span class="yc-ag-mini-wd">{{ $wd }}</span>
                        @endforeach
                        @foreach ($this->miniMonth() as $cell)
                            @php($d = $cell['date'])
                            <button type="button" wire:click="goTo('{{ $d->toDateString() }}', 'day')"
                                @class(['yc-ag-mini-day', 'is-out' => $d->month !== $cursor->month, 'is-today' => $d->isSameDay($today), 'is-sel' => $d->isSameDay($cursor), 'is-busy' => $cell['busy']])
                                aria-label="{{ $d->locale('tr')->translatedFormat('j F l') }}{{ $cell['busy'] ? ', kayıt var' : '' }}">{{ $d->day }}</button>
                        @endforeach
                    </div>
                </div>

                {{-- bugün --}}
                @php($todays = $this->todayList())
                <div class="yc-ag-card">
                    <p class="yc-ag-kicker">Bugün · {{ $today->locale('tr')->translatedFormat('j F l') }}</p>
                    @forelse ($todays as $o)
                        @include('filament.pages.agenda.mini-row', ['o' => $o, 'withDate' => false])
                    @empty
                        <p class="yc-ag-quiet">Bugün için kayıt yok.</p>
                    @endforelse
                </div>

                {{-- yaklaşanlar --}}
                @php($upcoming = $this->upcoming())
                <div class="yc-ag-card">
                    <p class="yc-ag-kicker">Yaklaşanlar</p>
                    @forelse ($upcoming as $o)
                        @include('filament.pages.agenda.mini-row', ['o' => $o, 'withDate' => true])
                    @empty
                        <p class="yc-ag-quiet">Önümüzdeki iki hafta boş.</p>
                    @endforelse
                </div>

                <div @class(['yc-ag-mailnote', 'is-warn' => ! $this->mailReady()])>
                    @if ($this->mailReady())
                        <x-filament::icon icon="heroicon-o-envelope" class="yc-ag-ico" />
                        <span>Hatırlatıcılar <strong>{{ auth()->user()->email }}</strong> adresine gider.
                            Sabah özeti {{ $this->digestEnabled() ? 'açık: kayıt olan günlerde 08.00’de gelir.' : 'kapalı.' }}</span>
                    @else
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="yc-ag-ico" />
                        <span>Site e-postası henüz ayarlanmadığı için hatırlatıcılar e-postayla gidemiyor. Süper yönetici <strong>Sistem › Ayarlar</strong> bölümünden ayarlayabilir.</span>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</x-filament-panels::page>
