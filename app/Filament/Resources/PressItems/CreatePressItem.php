<?php

namespace App\Filament\Resources\PressItems;

use Filament\Resources\Pages\CreateRecord;

class CreatePressItem extends CreateRecord
{
    protected static string $resource = PressItemResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
