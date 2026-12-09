<?php

namespace App\Filament\Resources\ArchiveCollections\RelationManagers;

use App\Filament\Resources\ArchiveCollections\ArchiveItemForm;
use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Services\ArchiveImporter;
use App\Support\Uploads;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Albümün içindeki fotoğraflar: toplu yükleme, sürükleyerek sıralama, kapak seçimi. */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Fotoğraflar ve belgeler';

    protected static ?string $modelLabel = 'kayıt';

    protected static ?string $pluralModelLabel = 'kayıtlar';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->items()->count() ?: null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(ArchiveItemForm::schema())->columns(1);
    }

    protected function album(): ArchiveCollection
    {
        /** @var ArchiveCollection */
        return $this->getOwnerRecord();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('media')
                ->orderBy('archive_collection_item.sort')->orderBy('archive_items.id'))
            ->reorderable('archive_collection_item.sort')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering) => $action
                ->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırala'))
            ->contentGrid(['default' => 1, 'sm' => 2, 'xl' => 3, '2xl' => 4])
            ->paginated([24, 48, 96, 'all'])->defaultPaginationPageOption(48)
            ->columns([
                Stack::make([
                    ViewColumn::make('preview')->view('filament.columns.archive-tile')
                        ->viewData(['coverId' => $this->album()->cover_item_id]),
                    TextColumn::make('title')->weight('medium')->wrap()
                        ->getStateUsing(fn (ArchiveItem $r) => trim((string) $r->t('title', 'tr')) ?: 'Başlıksız')
                        ->color(fn (ArchiveItem $r) => trim((string) $r->t('title', 'tr')) === '' ? 'gray' : null)
                        ->searchable(query: fn ($query, string $search) => $query->whereLocalizedLike('title', $search)),
                    TextColumn::make('date_text')->color('gray')->size('sm')
                        ->getStateUsing(fn (ArchiveItem $r) => collect([$r->dateLabel('tr'), $r->location])->filter()->join(' · ') ?: null),
                ])->space(2),
            ])
            ->headerActions([
                Action::make('upload')->label('Fotoğraf ekle')->icon('heroicon-o-cloud-arrow-up')
                    ->modalHeading('Albüme fotoğraf ekle')
                    ->modalDescription('Fotoğrafları (ya da PDF, ses, video dosyalarını) sürükleyip bırakın; her biri albümde ayrı bir kayıt olur. Tarih, fotoğrafın çekim bilgisinden kendiliğinden alınır. Başlık ve not sonradan, kayda tıklayarak eklenebilir.')
                    ->modalSubmitActionLabel('Albüme ekle')
                    ->schema([
                        FileUpload::make('files')->hiddenLabel()->multiple()->disk('local')->directory('bulk-upload')
                            ->maxFiles(200)->panelLayout('grid')->required()
                            // tür bazlı sınır: fotoğraf 30, PDF/ses 100, video 150 MB
                            ->acceptedFileTypes(Uploads::ARCHIVE_TYPES)->maxSize(Uploads::MAX_KB)->rule(Uploads::perTypeRule())
                            // özgün dosya adları korunur (indirilen PDF "a8Fk2….pdf" değil "mektup.pdf" olur)
                            ->storeFileNamesIn('names')
                            ->hint(null)
                            ->helperText(Uploads::archiveHint().' · tek seferde en fazla 200 dosya'),
                    ])
                    ->action(function (array $data) {
                        $result = app(ArchiveImporter::class)->importUploaded($data['files'], $this->album(), $data['names'] ?? []);
                        $count = $result['count'];
                        if ($result['failed'] === []) {
                            Notification::make()->title("{$count} kayıt albüme eklendi")->success()->send();

                            return;
                        }
                        // bir dosyanın hatası diğerlerini durdurmaz; eklenemeyenler adıyla bildirilir
                        Notification::make()->title("{$count} kayıt eklendi, ".count($result['failed']).' dosya eklenemedi')
                            ->body('Eklenemeyen: '.implode(', ', $result['failed']).'. Dosya bozuk olabilir; yeniden kaydedip tekrar deneyin.')
                            ->warning()->persistent()->send();
                    }),
                CreateAction::make()->label('Tek kayıt ekle')->color('gray')->icon('heroicon-o-plus')
                    ->modalHeading('Albüme kayıt ekle')
                    ->using(function (array $data) {
                        $item = ArchiveItem::create($data);
                        $sort = (int) $this->album()->items()->max('archive_collection_item.sort');
                        $this->album()->items()->attach($item->id, ['sort' => $sort + 1]);

                        return $item;
                    }),
            ])
            ->recordActions([
                Action::make('cover')->label('Kapak')->tooltip('Albüm kapağı yap')->icon('heroicon-o-star')->size('sm')
                    ->color(fn (ArchiveItem $r) => $this->album()->cover_item_id === $r->id ? 'warning' : 'gray')
                    ->visible(fn (ArchiveItem $r) => $r->isImage())
                    ->action(function (ArchiveItem $r) {
                        $this->album()->update(['cover_item_id' => $r->id]);
                        Notification::make()->title('Albüm kapağı değişti')->success()->send();
                    }),
                EditAction::make()->label('Düzenle')->size('sm')->modalHeading('Kaydı düzenle'),
                DeleteAction::make()->label('')->tooltip('Sil')->size('sm')
                    ->modalDescription('Kayıt ve dosyaları kalıcı olarak silinir.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('show')->label('Sitede göster')->icon('heroicon-o-eye')
                        ->action(fn (Collection $records) => $records->each->update(['visibility' => 'public']))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('hide')->label('Sitede gizle')->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['visibility' => 'private']))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-photo')
            ->emptyStateHeading('Bu albüm henüz boş')
            ->emptyStateDescription('“Fotoğraf ekle” düğmesiyle fotoğrafları sürükleyip bırakın; her biri ayrı bir kayıt olur.');
    }
}
