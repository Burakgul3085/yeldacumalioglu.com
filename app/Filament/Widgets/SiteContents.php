<?php

namespace App\Filament\Widgets;

use App\Filament\Support\SiteMap;
use Filament\Widgets\Widget;

/**
 * Panel ana sayfasında sitenin "İçindekiler"i: her bölüm için ne yönetildiği,
 * yönetim ekranlarına ve sitedeki sayfaya giden düğmeler.
 */
class SiteContents extends Widget
{
    protected static ?int $sort = -1;

    /** Kartlar menü gibi sayfayla birlikte gelir (sonradan yüklenip kaymaz). */
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.site-contents';

    protected function getViewData(): array
    {
        return ['cards' => SiteMap::cards()];
    }
}
