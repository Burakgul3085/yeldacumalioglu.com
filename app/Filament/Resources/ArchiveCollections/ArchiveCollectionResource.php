<?php

namespace App\Filament\Resources\ArchiveCollections;

use App\Filament\Resources\ArchiveItems\ArchiveItemResource;
use App\Filament\Support\Localized;
use App\Models\ArchiveCollection;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ArchiveCollectionResource extends Resource
{
    protected static ?string $model = ArchiveCollection::class;

    protected static ?string $slug = 'koleksiyonlar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';

    protected static string|\UnitEnum|null $navigationGroup = 'Dijital arşiv';

    protected static ?string $modelLabel = 'koleksiyon';

    protected static ?string $pluralModelLabel = 'Koleksiyonlar';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::tabs(fn (string $l, bool $d) => [
                TextInput::make("title.{$l}")->label('Koleksiyon adı')->required($d),
                RichEditor::make("description.{$l}")->label('Açıklama')->toolbarButtons([['bold', 'italic', 'link']]),
            ], 'collection'),
            Grid::make(2)->schema([
                ArchiveItemResource::visibilityField(),
                TextInput::make('slug')->label('Adres (slug)')->unique(ignoreRecord: true),
            ]),
            SpatieMediaLibraryFileUpload::make('cover')->label('Kapak görseli')->collection('cover')->image()->imageEditor(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')->collection('cover')->conversion('thumb')->label(''),
                Localized::column('title', 'Koleksiyon')->weight('bold'),
                TextColumn::make('items_count')->counts('items')->label('Öğe'),
                TextColumn::make('visibility')->label('Görünürlük')->badge()->formatStateUsing(fn ($state) => ArchiveCollection::VISIBILITIES[$state] ?? $state)
                    ->color(fn ($state) => ['public' => 'success', 'unlisted' => 'warning', 'private' => 'danger'][$state] ?? 'gray'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArchiveCollections::route('/'),
            'create' => CreateArchiveCollection::route('/create'),
            'edit' => EditArchiveCollection::route('/{record}/edit'),
        ];
    }
}
