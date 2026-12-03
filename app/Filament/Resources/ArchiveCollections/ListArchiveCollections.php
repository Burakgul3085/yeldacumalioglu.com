<?php

namespace App\Filament\Resources\ArchiveCollections;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArchiveCollections extends ListRecords
{
    protected static string $resource = ArchiveCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
