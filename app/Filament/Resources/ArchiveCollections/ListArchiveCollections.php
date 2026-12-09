<?php

namespace App\Filament\Resources\ArchiveCollections;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArchiveCollections extends ListRecords
{
    use ShowsSiteGuide;

    protected static string $resource = ArchiveCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
