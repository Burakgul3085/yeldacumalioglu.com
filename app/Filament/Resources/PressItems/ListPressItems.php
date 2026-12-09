<?php

namespace App\Filament\Resources\PressItems;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPressItems extends ListRecords
{
    use ShowsSiteGuide;

    protected static string $resource = PressItemResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
