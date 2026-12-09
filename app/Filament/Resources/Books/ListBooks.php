<?php

namespace App\Filament\Resources\Books;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBooks extends ListRecords
{
    use ShowsSiteGuide;

    protected static string $resource = BookResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()];
    }
}
