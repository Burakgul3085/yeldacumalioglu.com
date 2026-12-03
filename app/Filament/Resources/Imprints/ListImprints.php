<?php

namespace App\Filament\Resources\Imprints;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImprints extends ListRecords
{
    protected static string $resource = ImprintResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
