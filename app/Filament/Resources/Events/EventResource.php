<?php

namespace App\Filament\Resources\Events;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Event;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class EventResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Event::class;

    protected static ?string $slug = 'etkinlikler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|\UnitEnum|null $navigationGroup = Nav::EVENTS;

    protected static ?string $modelLabel = 'etkinlik';

    protected static ?string $pluralModelLabel = 'Etkinlikler';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::tabs(fn (string $l, bool $d) => [
                TextInput::make("title.{$l}")->label('Etkinlik adı')->required($d),
                RichEditor::make("description.{$l}")->label('Açıklama')->toolbarButtons([['bold', 'italic', 'link'], ['bulletList']]),
            ], 'event'),
            Grid::make(3)->schema([
                Select::make('type')->label('Tür')->options(Event::TYPES)->default('talk')->required(),
                DateTimePicker::make('starts_at')->label('Başlangıç')->required()->seconds(false),
                DateTimePicker::make('ends_at')->label('Bitiş')->seconds(false),
                TextInput::make('venue')->label('Mekân'),
                TextInput::make('city')->label('Şehir'),
                TextInput::make('url')->label('Bağlantı')->webAddress(),
                TextInput::make('slug')->label('Sayfa adresi')->helperText('Boş bırakırsanız başlıktan kendiliğinden oluşur; boşluk ve Türkçe harfler otomatik düzeltilir.')->unique(ignoreRecord: true),
                Toggle::make('is_published')->label('Yayında')->default(true)->inline(false),
            ]),
            SpatieMediaLibraryFileUpload::make('gallery')->label('Fotoğraflar')->collection('gallery')->multiple()->image()->reorderable(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                Localized::column('title', 'Etkinlik')->weight('bold')->description(fn (Event $r) => collect([$r->venue, $r->city])->filter()->join(', ')),
                TextColumn::make('type')->visibleFrom('md')->label('Tür')->badge()->formatStateUsing(fn ($state) => Event::TYPES[$state] ?? $state),
                TextColumn::make('starts_at')->label('Tarih')->dateTime('d.m.Y H:i')->sortable()
                    ->color(fn (Event $r) => $r->isUpcoming() ? 'success' : 'gray'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }
}
