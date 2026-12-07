<?php

namespace App\Filament\Resources\ArchiveCollections;

use App\Models\ArchiveCollection;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArchiveCollection extends EditRecord
{
    protected static string $resource = ArchiveCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('Sitede gör')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn (ArchiveCollection $record) => route('tr.archive.collection', array_filter(['collection' => $record->slug, 'k' => $record->visibility === 'unlisted' ? $record->share_token : null])))
                ->openUrlInNewTab(),
            DeleteAction::make()->modalDescription('Albüm ve içindeki bütün fotoğraflar kalıcı olarak silinir.'),
        ];
    }
}
