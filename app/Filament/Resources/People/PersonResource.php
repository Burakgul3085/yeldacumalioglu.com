<?php

namespace App\Filament\Resources\People;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Person;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PersonResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Person::class;

    protected static ?string $slug = 'kisiler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = Nav::IMPRINTS;

    protected static ?string $modelLabel = 'kişi';

    protected static ?string $pluralModelLabel = 'Yazar ve çevirmenler';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    /** Menüde yok: kişiler kitap ve fotoğraf formlarının içinden eklenir, adları oradan düzeltilir. */
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad soyad')->required()->maxLength(120)
                ->helperText('Kişiler kitap künyesinde (yazar, çevirmen, çizer, editör) adıyla görünür; ayrı bir kişi sayfası yoktur.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label('Ad')->searchable()->sortable()->weight('bold'),
                TextColumn::make('books_count')->counts('books')->label('Kitap')->sortable(),
            ])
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
