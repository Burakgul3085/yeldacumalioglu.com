<?php

namespace App\Filament\Resources\Imprints;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImprints extends ListRecords
{
    use ShowsSiteGuide;

    protected static string $resource = ImprintResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
