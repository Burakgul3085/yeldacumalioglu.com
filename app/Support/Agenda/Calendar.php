<?php

namespace App\Support\Agenda;

use App\Models\AgendaEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Ajanda kayıtlarını (tekrarlar dahil) istenen tarih aralığındaki günlere açar. */
final class Calendar
{
    /** Tek kayıttan tek seferde açılacak en fazla gün (çok uzun aralıkta her gün tekrarlanan kayıt için) */
    public const MAX_DATES = 1000;

    /** Tek kaydın aralıktaki günleri */
    public static function dates(AgendaEntry $entry, CarbonInterface $from, CarbonInterface $to): array
    {
        $start = CarbonImmutable::parse($entry->starts_on->toDateString());
        $from = CarbonImmutable::parse($from->toDateString());
        $to = CarbonImmutable::parse($to->toDateString());

        if (! $entry->isRepeating()) {
            return $start->betweenIncluded($from, $to) ? [$start] : [];
        }

        $until = $entry->repeat_until ? CarbonImmutable::parse($entry->repeat_until->toDateString()) : null;
        if ($until && $until->lessThan($to)) {
            $to = $until;
        }
        if ($to->lessThan($from) || $to->lessThan($start)) {
            return [];
        }
        $begin = $from->greaterThan($start) ? $from : $start;
        $dates = [];

        switch ($entry->repeat) {
            case 'daily':
                for ($d = $begin; $d->lessThanOrEqualTo($to); $d = $d->addDay()) {
                    $dates[] = $d;
                    if (count($dates) >= self::MAX_DATES) {
                        break;
                    }
                }
                break;

            case 'weekly':
                $d = $begin->addDays(($start->dayOfWeek - $begin->dayOfWeek + 7) % 7);
                for (; $d->lessThanOrEqualTo($to); $d = $d->addWeek()) {
                    $dates[] = $d;
                    if (count($dates) >= self::MAX_DATES) {
                        break;
                    }
                }
                break;

            case 'monthly':
                // 31'inde tekrarlanan kayıt kısa aylarda ayın son günü görünür
                for ($m = $begin->startOfMonth(); $m->lessThanOrEqualTo($to); $m = $m->addMonthNoOverflow()) {
                    $d = $m->setDay(min($start->day, $m->daysInMonth));
                    if ($d->betweenIncluded($begin, $to)) {
                        $dates[] = $d;
                    }
                }
                break;

            case 'yearly':
                // 29 Şubat artık olmayan yıllarda 28 Şubat'ta görünür
                for ($y = $begin->year; $y <= $to->year; $y++) {
                    $m = CarbonImmutable::create($y, $start->month, 1);
                    $d = $m->setDay(min($start->day, $m->daysInMonth));
                    if ($d->betweenIncluded($begin, $to)) {
                        $dates[] = $d;
                    }
                }
                break;
        }

        return array_slice($dates, 0, self::MAX_DATES);
    }

    /**
     * Kullanıcının aralıktaki tüm kayıt günleri, sıralı.
     *
     * @return Collection<int, Occurrence>
     */
    public static function between(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $fromDay = $from->toDateString();
        $toDay = $to->toDateString();

        $entries = AgendaEntry::query()->ownedBy($user)
            ->where('starts_on', '<=', $toDay)
            ->where(fn ($q) => $q
                ->where('starts_on', '>=', $fromDay)
                ->orWhere(fn ($q) => $q->where('repeat', '!=', 'none')
                    ->where(fn ($q) => $q->whereNull('repeat_until')->orWhere('repeat_until', '>=', $fromDay))))
            ->get();

        return self::expand($entries, $from, $to);
    }

    /** @return Collection<int, Occurrence> */
    public static function expand(iterable $entries, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $out = collect();
        foreach ($entries as $entry) {
            foreach (self::dates($entry, $from, $to) as $date) {
                $out->push(new Occurrence($entry, $date));
            }
        }

        return $out->sortBy(fn (Occurrence $o) => $o->sortKey())->values();
    }

    /** @return Collection<int, Occurrence> */
    public static function onDay(User $user, CarbonInterface $day): Collection
    {
        return self::between($user, $day, $day);
    }
}
