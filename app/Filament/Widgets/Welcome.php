<?php

namespace App\Filament\Widgets;

use Filament\Widgets\AccountWidget;

/** "Hoş geldin" kartı tam genişlikte: yarım genişlikte sağında boşluk kalıyordu. */
class Welcome extends AccountWidget
{
    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';
}
