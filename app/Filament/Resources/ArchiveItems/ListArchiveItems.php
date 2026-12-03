<?php

namespace App\Filament\Resources\ArchiveItems;

use App\Filament\Resources\ArchiveItems\ArchiveItemResource as R;
use App\Services\ArchiveImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;

class ListArchiveItems extends ListRecords
{
    protected static string $resource = R::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulk')
                ->label('Toplu yükle')
                ->icon('heroicon-o-cloud-arrow-up')
                ->color('gray')
                ->modalHeading('Arşive toplu yükleme')
                ->modalDescription('Her dosya ayrı bir arşiv öğesi olur. Başlık dosya adından, tarih fotoğrafın çekim bilgisinden (EXIF) otomatik alınır; sonra düzenleyebilirsiniz.')
                ->schema([
                    FileUpload::make('files')->label('Dosyalar')->multiple()->disk('local')->directory('bulk-upload')
                        ->preserveFilenames()->maxSize(204800)->maxFiles(200)->required(),
                    Grid::make(3)->schema([
                        Select::make('type')->label('Tür')->options(\App\Models\ArchiveItem::TYPES + ['auto' => 'Otomatik algıla'])->default('auto')->required(),
                        R::visibilityField()->columnSpan(2),
                    ]),
                    Select::make('collection_ids')->label('Koleksiyonlar')->multiple()
                        ->options(fn () => \App\Models\ArchiveCollection::all()->mapWithKeys(fn ($c) => [$c->id => $c->t('title')])),
                ])
                ->action(function (array $data) {
                    $count = app(ArchiveImporter::class)->importUploaded(
                        $data['files'], $data['type'], $data['visibility'], $data['collection_ids'] ?? []
                    );
                    Notification::make()->title("{$count} öğe arşive eklendi")->success()->send();
                }),
            CreateAction::make(),
        ];
    }
}
