<?php

namespace App\Filament\Widgets;

use App\Support\Agenda\Calendar;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

/** Panel ana sayfası: girişte günün ajandası (yalnızca kişinin kendi kayıtları). */
class TodayAgenda extends Widget
{
    protected static ?int $sort = -2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.today-agenda';

    public function getViewData(): array
    {
        $today = CarbonImmutable::today();
        $items = Calendar::onDay(auth()->user(), $today);
        $next = $items->isEmpty()
            ? Calendar::between(auth()->user(), $today->addDay(), $today->addDays(14))->reject->isDone()->first()
            : null;

        return ['today' => $today, 'items' => $items, 'next' => $next];
    }
}
