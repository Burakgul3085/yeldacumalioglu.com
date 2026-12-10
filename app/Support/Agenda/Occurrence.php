<?php

namespace App\Support\Agenda;

use App\Models\AgendaEntry;
use Carbon\CarbonImmutable;

/** Bir ajanda kaydının belirli bir güne düşen hâli (tekrarlı kayıtta her gün ayrı bir Occurrence'tır). */
final class Occurrence
{
    public function __construct(
        public readonly AgendaEntry $entry,
        public readonly CarbonImmutable $date,
    ) {}

    public function key(): string
    {
        return $this->entry->getKey().'@'.$this->date->toDateString();
    }

    public function isAllDay(): bool
    {
        return $this->entry->isAllDay();
    }

    public function startsAt(): ?CarbonImmutable
    {
        return $this->entry->isAllDay() ? null : $this->date->setTimeFromTimeString($this->entry->start_time);
    }

    public function endsAt(): ?CarbonImmutable
    {
        if ($this->entry->isAllDay() || blank($this->entry->end_time)) {
            return null;
        }
        $end = $this->date->setTimeFromTimeString($this->entry->end_time);

        return $end->greaterThan($this->startsAt()) ? $end : null;
    }

    public function isDone(): bool
    {
        return $this->entry->isDoneOn($this->date->toDateString());
    }

    /** "14.30 – 15.30", "14.30" ya da "Tüm gün" */
    public function timeLabel(): string
    {
        if ($this->isAllDay()) {
            return 'Tüm gün';
        }

        return $this->startsAt()->format('H.i').($this->endsAt() ? ' – '.$this->endsAt()->format('H.i') : '');
    }

    /** Sıralama anahtarı: önce tarih, aynı günde tüm gün kayıtları, sonra saat */
    public function sortKey(): string
    {
        return $this->date->toDateString().' '.($this->isAllDay() ? '00:00:00' : '1'.$this->entry->start_time).' '.str_pad((string) $this->entry->getKey(), 10, '0', STR_PAD_LEFT);
    }

    /**
     * Hatırlatıcıların gönderilme anları.
     *
     * @return array<string, CarbonImmutable>
     */
    public function fireTimes(): array
    {
        $morning = fn (CarbonImmutable $day) => $day->setTimeFromTimeString(AgendaEntry::MORNING);
        $times = [];

        foreach ($this->entry->activeReminders() as $key) {
            if ($this->isAllDay()) {
                $times[$key] = match ($key) {
                    'morning' => $morning($this->date),
                    '1d' => $morning($this->date->subDay()),
                    '1w' => $morning($this->date->subWeek()),
                };
            } else {
                $start = $this->startsAt();
                $times[$key] = match ($key) {
                    'at' => $start,
                    '15m' => $start->subMinutes(15),
                    '1h' => $start->subHour(),
                    '1d' => $start->subDay(),
                    '1w' => $start->subWeek(),
                    'morning' => $morning($this->date),
                };
            }
        }

        return $times;
    }
}
