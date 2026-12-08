<?php

namespace App\Filament\Resources\Users;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        // kişi kendi hesabını silemez (listede de gizli)
        return [DeleteAction::make()->hidden(fn () => $this->getRecord()->is(auth()->user()))];
    }
}
