<?php

namespace App\Filament\Pages;

use App\Models\AgendaEntry;
use App\Support\Agenda\Calendar;
use App\Support\Agenda\Occurrence;
use App\Support\MailSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Ajanda: yalnızca giriş yapan kişinin kendi notları, randevuları ve hatırlatıcıları.
 * Ay / hafta / gün görünümü, arama, sürükle-bırak; hatırlatıcılar ve sabah özeti e-postayla gider
 * (bkz. App\Console\Commands\SendAgendaMail). Kayıtlar siteye ve işlem günlüğüne yansımaz.
 */
class Agenda extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Ajanda';

    protected static ?string $title = 'Ajanda';

    protected static ?int $navigationSort = -1;

    protected static ?string $slug = 'ajanda';

    protected string $view = 'filament.pages.agenda';

    public const VIEWS = ['month' => 'Ay', 'week' => 'Hafta', 'day' => 'Gün'];

    #[Url(as: 'gorunum')]
    public string $mode = 'month';

    #[Url(as: 'gun')]
    public string $day = '';

    public string $search = '';

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public function getSubheading(): ?string
    {
        return 'Yalnızca size görünür: notlarınız, randevularınız ve hatırlatıcılarınız. Hatırlatıcılar e-posta adresinize gider.';
    }

    public function mount(): void
    {
        if (! array_key_exists($this->mode, self::VIEWS)) {
            $this->mode = 'month';
        }
        $this->day = $this->cursor()->toDateString();
    }

    // ---------------------------------------------------------------- gezinme

    public function cursor(): CarbonImmutable
    {
        try {
            $day = $this->day !== '' ? CarbonImmutable::createFromFormat('!Y-m-d', $this->day) : null;
        } catch (\Throwable) {
            $day = null;
        }

        return $day ?: CarbonImmutable::today();
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::today();
    }

    public function setMode(string $mode): void
    {
        if (array_key_exists($mode, self::VIEWS)) {
            $this->mode = $mode;
        }
    }

    public function goTo(string $date, ?string $mode = null): void
    {
        try {
            $this->day = CarbonImmutable::createFromFormat('!Y-m-d', $date)->toDateString();
        } catch (\Throwable) {
            return;
        }
        if ($mode) {
            $this->setMode($mode);
        }
    }

    public function goToday(): void
    {
        $this->day = $this->today()->toDateString();
    }

    public function step(int $direction): void
    {
        $c = $this->cursor();
        $direction = $direction < 0 ? -1 : 1;
        $this->day = match ($this->mode) {
            'month' => $c->startOfMonth()->addMonthsNoOverflow($direction)->toDateString(),
            'week' => $c->addWeeks($direction)->toDateString(),
            default => $c->addDays($direction)->toDateString(),
        };
    }

    /** Görünümün kapsadığı aralık (ay görünümünde tam haftalar) */
    public function range(): array
    {
        $c = $this->cursor();

        return match ($this->mode) {
            'month' => [$c->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY), $c->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay()],
            'week' => [$c->startOfWeek(CarbonImmutable::MONDAY), $c->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay()],
            default => [$c, $c],
        };
    }

    public function periodTitle(): string
    {
        $c = $this->cursor()->locale('tr');
        [$from, $to] = $this->range();

        return match ($this->mode) {
            'month' => $c->translatedFormat('F Y'),
            'week' => $from->month === $to->month
                ? $from->day.' – '.$to->locale('tr')->translatedFormat('j F Y')
                : $from->locale('tr')->translatedFormat('j F').' – '.$to->locale('tr')->translatedFormat('j F Y'),
            default => $c->translatedFormat('j F Y'),
        };
    }

    // ---------------------------------------------------------------- veri

    /** @return Collection<string, Collection<int, Occurrence>> güne göre */
    public function occurrencesByDay(): Collection
    {
        [$from, $to] = $this->range();

        return Calendar::between(auth()->user(), $from, $to)->groupBy(fn (Occurrence $o) => $o->date->toDateString());
    }

    /** @return Collection<int, Occurrence> */
    public function todayList(): Collection
    {
        return Calendar::onDay(auth()->user(), $this->today());
    }

    /** @return Collection<int, Occurrence> */
    public function upcoming(): Collection
    {
        return Calendar::between(auth()->user(), $this->today()->addDay(), $this->today()->addDays(14))
            ->reject->isDone()->take(8)->values();
    }

    /** Küçük takvim: imlecin ayı, kayıt olan günler işaretli */
    public function miniMonth(): array
    {
        $c = $this->cursor();
        $from = $c->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $to = $c->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
        $busy = Calendar::between(auth()->user(), $from, $to)
            ->map(fn (Occurrence $o) => $o->date->toDateString())->unique()->flip();

        $days = [];
        for ($d = $from; $d->lessThanOrEqualTo($to); $d = $d->addDay()) {
            $days[] = ['date' => $d, 'busy' => $busy->has($d->toDateString())];
        }

        return $days;
    }

    /** Arama: başlıkta ve notta geçen kayıtlar */
    public function searchResults(): Collection
    {
        $term = trim($this->search);
        if (mb_strlen($term) < 2) {
            return collect();
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        return AgendaEntry::query()->ownedBy(auth()->user())
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('notes', 'like', $like))
            ->orderByDesc('starts_on')->limit(30)->get();
    }

    public function digestEnabled(): bool
    {
        return (bool) auth()->user()->refresh()->agenda_digest;
    }

    public function mailReady(): bool
    {
        try {
            return MailSettings::isConfigured();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Haftalık görünümde aynı saatlere düşen kayıtları yan yana dizer.
     *
     * @return array<int, array{o: Occurrence, top: float, height: float, lane: int, lanes: int}>
     */
    public static function layoutDay(Collection $occurrences, float $hourHeight = 52): array
    {
        $items = $occurrences->reject->isAllDay()->map(function (Occurrence $o) {
            $start = $o->startsAt();
            $end = $o->endsAt() ?? $start->addHour();
            $s = $start->hour * 60 + $start->minute;
            $e = max($s + 30, $end->isSameDay($start) ? $end->hour * 60 + $end->minute : 24 * 60);

            return ['o' => $o, 's' => $s, 'e' => min($e, 24 * 60)];
        })->sortBy('s')->values()->all();

        $out = [];
        $cluster = [];
        $clusterEnd = -1;
        $flush = function () use (&$cluster, &$out) {
            $lanes = [];
            foreach ($cluster as $i => $item) {
                $lane = 0;
                while (isset($lanes[$lane]) && $lanes[$lane] > $item['s']) {
                    $lane++;
                }
                $lanes[$lane] = $item['e'];
                $cluster[$i]['lane'] = $lane;
            }
            foreach ($cluster as $item) {
                $out[] = $item + ['lanes' => count($lanes)];
            }
            $cluster = [];
        };
        foreach ($items as $item) {
            if ($cluster && $item['s'] >= $clusterEnd) {
                $flush();
            }
            $cluster[] = $item;
            $clusterEnd = max($clusterEnd, $item['e']);
        }
        if ($cluster) {
            $flush();
        }

        return array_map(fn ($i) => [
            'o' => $i['o'],
            'top' => $i['s'] / 60 * $hourHeight,
            'height' => max(($i['e'] - $i['s']) / 60 * $hourHeight - 2, 22),
            'lane' => $i['lane'],
            'lanes' => $i['lanes'],
        ], $out);
    }

    // ---------------------------------------------------------------- işlemler

    protected function findEntry(mixed $id): ?AgendaEntry
    {
        return AgendaEntry::query()->ownedBy(auth()->user())->find((int) $id);
    }

    public function toggleDone(int $id, string $date): void
    {
        $entry = $this->findEntry($id);
        if (! $entry || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return;
        }
        $done = collect($entry->done_dates ?? []);
        $done = $done->contains($date) ? $done->reject(fn ($d) => $d === $date) : $done->push($date);
        $entry->done_dates = $done->unique()->sort()->values()->all() ?: null;
        $entry->save();
    }

    /** Sürükle-bırak: tekrarsız kaydı başka güne (ve haftalık görünümde başka saate) taşır */
    public function moveEntry(int $id, string $date, ?int $hour = null): void
    {
        $entry = $this->findEntry($id);
        if (! $entry || $entry->isRepeating()) {
            return;
        }
        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return;
        }
        $entry->starts_on = $day;
        if ($hour !== null && $hour >= 0 && $hour <= 23) {
            $duration = ($entry->start_time && $entry->end_time)
                ? CarbonImmutable::parse($entry->start_time)->diffInMinutes(CarbonImmutable::parse($entry->end_time), false)
                : null;
            $minute = $entry->start_time ? (int) substr($entry->start_time, 3, 2) : 0;
            $start = $day->setTime($hour, $minute);
            $entry->start_time = $start->format('H:i:s');
            $entry->end_time = $duration > 0 && $start->addMinutes($duration)->isSameDay($start)
                ? $start->addMinutes($duration)->format('H:i:s')
                : null;
        }
        $entry->done_dates = null;
        $entry->save();

        Notification::make()->title('Taşındı: '.$day->locale('tr')->translatedFormat('j F l'))->success()->send();
    }

    public function toggleDigest(): void
    {
        $user = auth()->user()->refresh();
        $user->forceFill(['agenda_digest' => ! $user->agenda_digest])->save();

        Notification::make()
            ->title($user->agenda_digest ? 'Sabah özeti açıldı' : 'Sabah özeti kapatıldı')
            ->body($user->agenda_digest ? 'Kayıt olan günlerde sabah 08.00’de e-postanıza gelir.' : 'Hatırlatıcılarınız yine gönderilir.')
            ->success()->send();
    }

    // ---------------------------------------------------------------- kayıt penceresi

    protected function entrySchema(): array
    {
        return [
            TextInput::make('title')->label('Başlık')->required()->maxLength(160)
                ->placeholder('Ör. Fuar toplantısı, Ayşe’yi ara, kapak provası')->autofocus(),
            Grid::make(['default' => 1, 'sm' => 3])->schema([
                DatePicker::make('starts_on')->label('Tarih')->required()->native(false)
                    ->displayFormat('j F Y, l')->locale('tr')->firstDayOfWeek(1)->closeOnDateSelection(),
                TimePicker::make('start_time')->label('Saat')->seconds(false)->native(false)
                    ->placeholder('Tüm gün')->helperText('Boş bırakırsanız tüm gün.')->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                        $allowed = array_keys($state ? AgendaEntry::TIMED_REMINDERS : AgendaEntry::ALLDAY_REMINDERS);
                        $set('reminders', array_values(array_intersect((array) $get('reminders'), $allowed)));
                        if (! $state) {
                            $set('end_time', null);
                        }
                    }),
                TimePicker::make('end_time')->label('Bitiş (isteğe bağlı)')->seconds(false)->native(false)
                    ->disabled(fn (Get $get) => blank($get('start_time')))
                    ->after('start_time')->validationMessages(['after' => 'Bitiş saati başlangıçtan sonra olmalı.']),
            ]),
            RichEditor::make('notes')->label('Not')
                ->toolbarButtons([['bold', 'italic', 'underline', 'strike'], ['bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']])
                ->placeholder('Aklınızdakileri yazın…')->extraInputAttributes(['style' => 'min-height: 7rem']),
            ToggleButtons::make('color')->label('Renk')->inline()->required()->default('wine')
                ->options(collect(AgendaEntry::COLORS)->map(fn ($c) => $c['label'])->all())
                ->colors(collect(AgendaEntry::COLORS)->map(fn ($c) => Color::hex($c['hex']))->all())
                ->icons(collect(AgendaEntry::COLORS)->map(fn () => 'heroicon-s-bookmark')->all()),
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                Select::make('repeat')->label('Tekrar')->options(AgendaEntry::REPEATS)->default('none')
                    ->selectablePlaceholder(false)->native(false)->live(),
                DatePicker::make('repeat_until')->label('Şu tarihe kadar (isteğe bağlı)')->native(false)
                    ->displayFormat('j F Y')->locale('tr')->firstDayOfWeek(1)->closeOnDateSelection()
                    ->placeholder('Süresiz')
                    ->visible(fn (Get $get) => ($get('repeat') ?? 'none') !== 'none')
                    ->afterOrEqual('starts_on')->validationMessages(['after_or_equal' => 'Bitiş tarihi kaydın tarihinden önce olamaz.']),
            ]),
            CheckboxList::make('reminders')->label('E-postayla hatırlat')
                ->options(fn (Get $get) => filled($get('start_time')) ? AgendaEntry::TIMED_REMINDERS : AgendaEntry::ALLDAY_REMINDERS)
                ->columns(['default' => 1, 'sm' => 3])->gridDirection('row')
                ->helperText(fn () => 'Hatırlatıcılar '.auth()->user()->email.' adresine gider.'
                    .($this->mailReady() ? '' : ' Dikkat: site e-postası henüz ayarlanmadığı için şu an gönderilemez (Sistem › Ayarlar).')),
        ];
    }

    protected function clean(array $data): array
    {
        $data['start_time'] = filled($data['start_time'] ?? null) ? $data['start_time'] : null;
        $data['end_time'] = $data['start_time'] && filled($data['end_time'] ?? null) ? $data['end_time'] : null;
        $data['repeat'] = array_key_exists($data['repeat'] ?? 'none', AgendaEntry::REPEATS) ? $data['repeat'] : 'none';
        $data['repeat_until'] = $data['repeat'] !== 'none' ? ($data['repeat_until'] ?? null) : null;
        $data['color'] = array_key_exists($data['color'] ?? '', AgendaEntry::COLORS) ? $data['color'] : 'wine';
        $allowed = array_keys($data['start_time'] ? AgendaEntry::TIMED_REMINDERS : AgendaEntry::ALLDAY_REMINDERS);
        $data['reminders'] = array_values(array_intersect($allowed, (array) ($data['reminders'] ?? []))) ?: null;
        $data['notes'] = AgendaEntry::safeHtml($data['notes'] ?? null) ?: null;

        return $data;
    }

    public function createEntryAction(): Action
    {
        return Action::make('createEntry')
            ->label('Yeni kayıt')->icon('heroicon-m-plus')
            ->modalHeading('Yeni kayıt')->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Kaydet')
            ->schema(fn () => $this->entrySchema())
            ->fillForm(function (array $arguments) {
                $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($arguments['date'] ?? '')) ? $arguments['date'] : $this->cursor()->toDateString();
                $hour = isset($arguments['hour']) ? max(0, min(23, (int) $arguments['hour'])) : null;

                return [
                    'starts_on' => $date,
                    'start_time' => $hour !== null ? sprintf('%02d:00', $hour) : null,
                    'end_time' => $hour !== null && $hour < 23 ? sprintf('%02d:00', $hour + 1) : null,
                    'color' => 'wine',
                    'repeat' => 'none',
                    'reminders' => [],
                ];
            })
            ->action(function (array $data) {
                $entry = new AgendaEntry($this->clean($data));
                $entry->user()->associate(auth()->user());
                $entry->save();
                Notification::make()->title('Ajandaya eklendi')->success()->send();
            });
    }

    public function editEntryAction(): Action
    {
        return Action::make('editEntry')
            ->modalHeading(fn (array $arguments) => $this->findEntry($arguments['id'] ?? 0)?->title ?? 'Kayıt')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Kaydet')
            ->schema(fn () => $this->entrySchema())
            ->fillForm(function (array $arguments) {
                $entry = $this->findEntry($arguments['id'] ?? 0);

                return $entry ? [
                    'title' => $entry->title,
                    'notes' => $entry->notes,
                    'starts_on' => $entry->starts_on->toDateString(),
                    'start_time' => $entry->startTime(),
                    'end_time' => $entry->endTime(),
                    'color' => $entry->color,
                    'repeat' => $entry->repeat,
                    'repeat_until' => $entry->repeat_until?->toDateString(),
                    'reminders' => $entry->activeReminders(),
                ] : [];
            })
            ->extraModalFooterActions([
                Action::make('deleteEntry')->label('Sil')->color('danger')->link()->icon('heroicon-m-trash')
                    ->requiresConfirmation()
                    ->modalHeading('Kayıt silinsin mi?')
                    ->modalDescription(fn () => ($this->findEntry($this->mountedActions[0]['arguments']['id'] ?? 0)?->isRepeating()
                        ? 'Bu tekrarlı kaydın tüm günleri silinir. '
                        : '').'Bu işlem geri alınamaz.')
                    ->modalSubmitActionLabel('Evet, sil')
                    ->cancelParentActions()
                    ->action(function () {
                        $this->findEntry($this->mountedActions[0]['arguments']['id'] ?? 0)?->delete();
                        Notification::make()->title('Kayıt silindi')->success()->send();
                    }),
            ])
            ->action(function (array $data, array $arguments) {
                $entry = $this->findEntry($arguments['id'] ?? 0);
                if (! $entry) {
                    Notification::make()->title('Kayıt bulunamadı')->danger()->send();

                    return;
                }
                $entry->fill($this->clean($data));
                if ($entry->isDirty(['starts_on', 'repeat'])) {
                    $entry->done_dates = null;
                }
                $entry->save();
                Notification::make()->title('Kaydedildi')->success()->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('digest')
                ->label(fn () => $this->digestEnabled() ? 'Sabah özeti: açık' : 'Sabah özeti: kapalı')
                ->icon(fn () => $this->digestEnabled() ? 'heroicon-o-bell-alert' : 'heroicon-o-bell-slash')
                ->color('gray')
                ->tooltip('Kayıt olan günlerde sabah 08.00’de o günün listesi e-postanıza gelir.')
                ->action(fn () => $this->toggleDigest()),
            $this->createEntryAction(),
        ];
    }
}
