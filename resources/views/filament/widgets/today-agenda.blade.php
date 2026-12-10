<x-filament-widgets::widget>
    <x-filament::section class="yc-ag" icon="heroicon-o-calendar-days" icon-color="warning">
        <x-slot name="heading">Bugün ajandada</x-slot>
        <x-slot name="description">{{ $today->locale('tr')->translatedFormat('j F Y, l') }}</x-slot>
        <x-slot name="afterHeader">
            <x-filament::link :href="\App\Filament\Pages\Agenda::getUrl()" icon="heroicon-m-arrow-right" icon-position="after" size="sm">Ajandayı aç</x-filament::link>
        </x-slot>

        @if ($items->isEmpty())
            <p class="yc-ag-quiet">
                Bugün için kayıt yok.
                @if ($next)
                    Sıradaki: <a href="{{ \App\Filament\Pages\Agenda::getUrl(['gun' => $next->date->toDateString(), 'gorunum' => 'day']) }}" style="color: var(--ag-wine)">{{ $next->entry->title }}</a>,
                    {{ $next->date->locale('tr')->translatedFormat('j F l') }}{{ $next->isAllDay() ? '' : ' '.$next->startsAt()->format('H.i') }}.
                @endif
            </p>
        @else
            <div class="yc-agw-list">
                @foreach ($items as $o)
                    <a href="{{ \App\Filament\Pages\Agenda::getUrl(['gun' => $today->toDateString(), 'gorunum' => 'day']) }}" @class(['yc-agw-row', 'is-done' => $o->isDone()]) style="--c: {{ $o->entry->hex() }}">
                        <span class="yc-agw-time">{{ $o->isAllDay() ? 'Tüm gün' : $o->startsAt()->format('H.i') }}</span>
                        <span class="yc-agw-title">{{ $o->entry->title }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
