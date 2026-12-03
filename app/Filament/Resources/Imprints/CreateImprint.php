<?php

namespace App\Filament\Resources\Imprints;

use Filament\Resources\Pages\CreateRecord;

class CreateImprint extends CreateRecord
{
    protected static string $resource = ImprintResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
