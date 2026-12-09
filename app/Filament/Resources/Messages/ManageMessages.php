<?php

namespace App\Filament\Resources\Messages;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMessages extends ManageRecords
{
    use ShowsSiteGuide;

    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
