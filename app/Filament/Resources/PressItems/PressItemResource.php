<?php

namespace App\Filament\Resources\PressItems;

use App\Filament\Support\Localized;
use App\Models\ArchiveItem;
use App\Models\PressItem;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PressItemResource extends Resource
{
    protected static ?string $model = PressItem::class;

    protected static ?string $slug = 'basinda';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|\UnitEnum|null $navigationGroup = 'Kamusal';

    protected static ?string $modelLabel = 'basın kaydı';

    protected static ?string $pluralModelLabel = 'Basında';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::tabs(fn (string $l, bool $d) => [
                TextInput::make("title.{$l}")->label('Başlık')->required($d),
                Textarea::make("excerpt.{$l}")->label('Kısa özet')->rows(2),
                Textarea::make("quote.{$l}")->label('Öne çıkan cümle')->rows(2)->helperText('Röportajdan çarpıcı bir söz.'),
            ], 'press'),
            Grid::make(3)->schema([
                TextInput::make('outlet')->label('Yayın organı')->required()->placeholder('Sabah, Habertürk, CNN Türk…'),
                Select::make('type')->label('Tür')->options(PressItem::TYPES)->default('interview')->required(),
                DatePicker::make('published_on')->label('Tarih'),
                TextInput::make('author')->label('Muhabir / programcı'),
                TextInput::make('url')->label('Bağlantı')->url()->columnSpan(2),
            ]),
            SpatieMediaLibraryFileUpload::make('clipping')->label('Kupür / ekran görüntüsü')->collection('clipping')->multiple()->image()->reorderable(),
            Select::make('archive_item_id')->label('İlgili arşiv öğesi')->searchable()
                ->options(fn () => ArchiveItem::latest()->limit(200)->get()->mapWithKeys(fn ($a) => [$a->id => $a->t('title')])),
            Grid::make(2)->schema([
                Toggle::make('is_featured')->label('Öne çıkan'),
                Toggle::make('is_published')->label('Yayında')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_on', 'desc')
            ->columns([
                Localized::column('title', 'Başlık')->weight('bold')->description(fn (PressItem $r) => $r->outlet),
                TextColumn::make('type')->label('Tür')->badge()->formatStateUsing(fn ($state) => PressItem::TYPES[$state] ?? $state),
                TextColumn::make('published_on')->label('Tarih')->date('d.m.Y')->sortable(),
                ToggleColumn::make('is_featured')->label('Öne çıkan'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->filters([SelectFilter::make('type')->label('Tür')->options(PressItem::TYPES)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPressItems::route('/'),
            'create' => CreatePressItem::route('/create'),
            'edit' => EditPressItem::route('/{record}/edit'),
        ];
    }
}
