<?php

namespace App\Filament\Resources\ArchiveCollections;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArchiveCollection extends EditRecord
{
    protected static string $resource = ArchiveCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
