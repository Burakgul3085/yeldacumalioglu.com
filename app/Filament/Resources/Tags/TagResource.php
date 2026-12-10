<?php

namespace App\Filament\Resources\Tags;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Tag;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TagResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Tag::class;

    protected static ?string $slug = 'etiketler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $modelLabel = 'etiket';

    protected static ?string $pluralModelLabel = 'Türler ve etiketler';

    protected static ?int $navigationSort = 2;

    /** Menüde yok: türler ve etiketler kitap / fotoğraf formlarının içinden eklenir ve adları oradan düzeltilir. */
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Kullanım yeri')->options(Tag::TYPES)->required(),
            Localized::text('name', 'Ad', required: true),
            TextInput::make('slug')->label('Sayfa adresi')->helperText('Boş bırakırsanız başlıktan kendiliğinden oluşur; boşluk ve Türkçe harfler otomatik düzeltilir.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Localized::column('name', 'Ad')->weight('bold'),
                TextColumn::make('type')->label('Kullanım')->badge()->formatStateUsing(fn ($state) => Tag::TYPES[$state] ?? $state),
                TextColumn::make('slug')->visibleFrom('md')->label('Adres')->color('gray'),
            ])
            ->filters([SelectFilter::make('type')->label('Kullanım')->options(Tag::TYPES)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTags::route('/')];
    }
}
