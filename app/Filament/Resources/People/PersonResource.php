<?php

namespace App\Filament\Resources\People;

use App\Filament\Support\Localized;
use App\Models\Person;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static ?string $slug = 'kisiler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Yayıncılık';

    protected static ?string $modelLabel = 'kişi';

    protected static ?string $pluralModelLabel = 'Yazarlar ve kişiler';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                TextInput::make('name')->label('Ad soyad')->required(),
                TextInput::make('slug')->label('Adres (slug)')->unique(ignoreRecord: true),
                TextInput::make('website')->label('Web sitesi')->url(),
            ]),
            SpatieMediaLibraryFileUpload::make('photo')->label('Fotoğraf')->collection('photo')->image()->imageEditor()->avatar(),
            Localized::tabs(fn (string $l) => [RichEditor::make("bio.{$l}")->label('Biyografi')], 'bio'),
            Grid::make(2)->schema([
                Toggle::make('is_discovery')->label('Yelda Cumalıoğlu\'nun keşfettiği yazar')->helperText('"Keşifler" bölümünde gösterilir.'),
                Toggle::make('is_active')->label('Sitede göster')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')->collection('photo')->conversion('thumb')->circular()->label(''),
                TextColumn::make('name')->label('Ad')->searchable()->sortable()->weight('bold'),
                TextColumn::make('books_count')->counts('books')->label('Kitap'),
                ToggleColumn::make('is_discovery')->label('Keşif'),
                ToggleColumn::make('is_active')->label('Sitede'),
            ])
            ->filters([TernaryFilter::make('is_discovery')->label('Keşifler')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
            'create' => CreatePerson::route('/create'),
            'edit' => EditPerson::route('/{record}/edit'),
        ];
    }
}
