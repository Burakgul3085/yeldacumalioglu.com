<?php

namespace App\Filament\Resources\TimelineEntries;

use Filament\Resources\Pages\CreateRecord;

class CreateTimelineEntry extends CreateRecord
{
    protected static string $resource = TimelineEntryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
