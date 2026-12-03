<?php

namespace App\Filament\Resources\Imprints;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditImprint extends EditRecord
{
    protected static string $resource = ImprintResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
