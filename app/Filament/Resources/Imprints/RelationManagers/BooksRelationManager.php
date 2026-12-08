<?php

namespace App\Filament\Resources\Imprints\RelationManagers;

use App\Filament\Resources\Books\BookResource;
use App\Models\Book;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Yayınevinin kitapları: yayınevi düzenlenirken kitaplarını görme ve yenisini ekleme.
 * Kitap formu tam sayfa açılır (kapaklar, künye, kişiler); yeni kitapta bu yayınevi seçili gelir.
 */
class BooksRelationManager extends RelationManager
{
    protected static string $relationship = 'books';

    protected static ?string $title = 'Kitapları';

    protected static ?string $modelLabel = 'kitap';

    protected static ?string $pluralModelLabel = 'kitaplar';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->books()->count() ?: null;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['people', 'media']))
            ->defaultSort('published_on', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')->collection('cover')->conversion('thumb')->label('')->height(64),
                TextColumn::make('title')->label('Kitap')->searchable()->sortable()->weight('bold')
                    ->description(fn (Book $r) => $r->people->where('pivot.role', 'author')->pluck('name')->join(', ')),
                TextColumn::make('published_on')->visibleFrom('md')->label('Yayın')->date('Y')->sortable(),
                TextColumn::make('isbn')->label('ISBN')->toggleable(isToggledHiddenByDefault: true)->searchable(),
                ToggleColumn::make('is_featured')->visibleFrom('md')->label('Öne çıkan')
                    ->tooltip('Yayınevi sayfasında “Raftan seçilen” vitrinine çıkar'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->filters([
                TernaryFilter::make('is_featured')->label('Öne çıkan'),
                TernaryFilter::make('is_published')->label('Yayında'),
            ])
            ->headerActions([
                Action::make('newBook')->label('Yeni kitap ekle')->icon('heroicon-o-plus')
                    ->url(fn () => BookResource::getUrl('create', ['yayinevi' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                EditAction::make()->url(fn (Book $record) => BookResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ])
            ->recordUrl(fn (Book $record) => BookResource::getUrl('edit', ['record' => $record]))
            ->paginated([12, 24, 48, 'all'])->defaultPaginationPageOption(24)
            ->emptyStateHeading('Bu yayınevine henüz kitap eklenmedi')
            ->emptyStateDescription('“Yeni kitap ekle” ile ilk kitabı ekleyin; yayınevi sayfasındaki rafta görünür.');
    }
}
