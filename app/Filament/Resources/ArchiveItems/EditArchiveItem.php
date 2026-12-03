<?php

namespace App\Filament\Resources\ArchiveItems;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArchiveItem extends EditRecord
{
    protected static string $resource = ArchiveItemResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
