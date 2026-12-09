<?php

namespace App\Filament\Resources\Pages;

use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        // ana sayfa kaydı silinemez: silinirse sitenin ana sayfası boş kalırdı
        return [DeleteAction::make()->hidden(fn () => $this->getRecord()->is(Page::homePage()))];
    }
}
