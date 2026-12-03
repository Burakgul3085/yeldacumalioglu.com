<?php

namespace App\Filament\Resources\ArchiveItems;

use Filament\Resources\Pages\CreateRecord;

class CreateArchiveItem extends CreateRecord
{
    protected static string $resource = ArchiveItemResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
