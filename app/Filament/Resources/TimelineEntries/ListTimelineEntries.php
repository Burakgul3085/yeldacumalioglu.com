<?php

namespace App\Filament\Resources\TimelineEntries;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTimelineEntries extends ListRecords
{
    use ShowsSiteGuide;

    protected static string $resource = TimelineEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
