<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Liste sayfalarında yol gösterme: başlığın altında bu kayıtların sitede nerede
 * göründüğünü anlatan bir cümle ve o sayfayı yeni sekmede açan "Sitede gör" düğmesi.
 */
trait ShowsSiteGuide
{
    public function getSubheading(): string|Htmlable|null
    {
        return SiteMap::guide(static::getResource())['text'] ?? null;
    }

    /** @return list<Action> */
    protected function siteGuideActions(): array
    {
        $url = SiteMap::guide(static::getResource())['url'] ?? null;

        return $url ? [
            Action::make('viewOnSite')
                ->label('Sitede gör')
                ->icon('heroicon-m-arrow-top-right-on-square')
                ->color('gray')
                ->url($url, shouldOpenInNewTab: true),
        ] : [];
    }
}
