<?php

namespace App\Filament\Resources\TimelineEntries;

use App\Filament\Support\Localized;
use App\Models\TimelineEntry;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TimelineEntryResource extends Resource
{
    protected static ?string $model = TimelineEntry::class;

    protected static ?string $slug = 'hikaye';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|\UnitEnum|null $navigationGroup = 'Kamusal';

    protected static ?string $modelLabel = 'hikâye bölümü';

    protected static ?string $pluralModelLabel = 'Hikâye / zaman tüneli';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::tabs(fn (string $l, bool $d) => [
                Grid::make(3)->schema([
                    TextInput::make("period.{$l}")->label('Dönem')->placeholder("2006, 1990'lar, Bugün")->required($d),
                    TextInput::make("title.{$l}")->label('Başlık')->required($d)->columnSpan(2),
                ]),
                Textarea::make("body.{$l}")->label('Kısa metin (ana sayfa)')->rows(2),
                RichEditor::make("detail.{$l}")->label('Uzun anlatım (Hikâye sayfası)'),
            ], 'timeline'),
            SpatieMediaLibraryFileUpload::make('image')->label('Görsel')->collection('image')->image()->imageEditor(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')->label('No')->formatStateUsing(fn ($state, $rowLoop) => roman($rowLoop->iteration, true).'.'),
                Localized::column('period', 'Dönem'),
                Localized::column('title', 'Başlık')->weight('bold'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimelineEntries::route('/'),
            'create' => CreateTimelineEntry::route('/create'),
            'edit' => EditTimelineEntry::route('/{record}/edit'),
        ];
    }
}
