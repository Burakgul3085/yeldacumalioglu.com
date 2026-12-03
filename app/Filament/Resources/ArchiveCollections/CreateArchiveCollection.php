<?php

namespace App\Filament\Resources\ArchiveCollections;

use Filament\Resources\Pages\CreateRecord;

class CreateArchiveCollection extends CreateRecord
{
    protected static string $resource = ArchiveCollectionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
