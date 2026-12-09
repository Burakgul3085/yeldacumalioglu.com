<?php

namespace App\Filament\Resources\TimelineEntries;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\TimelineEntry;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TimelineEntryResource extends Resource
{
    use PanelResource;

    protected static ?string $model = TimelineEntry::class;

    protected static ?string $slug = 'hikaye';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|\UnitEnum|null $navigationGroup = Nav::PORTRE;

    protected static ?string $modelLabel = 'zaman tüneli bölümü';

    protected static ?string $pluralModelLabel = 'Portre / zaman tüneli';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Zaman tüneli';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Metin')->schema([
                Localized::tabs(fn (string $l, bool $d) => [
                    Grid::make(3)->schema([
                        TextInput::make("period.{$l}")->label('Dönem')->placeholder('2006, 1990’lar, Kamu yılları, Bugün')->required($d)->maxLength(40),
                        TextInput::make("title.{$l}")->label('Başlık')->required($d)->maxLength(120)->columnSpan(2),
                    ]),
                    Textarea::make("body.{$l}")->label('Kısa metin')->rows(2)->maxLength(400)
                        ->helperText('Ana sayfadaki zaman tünelinde ve Portre sayfasında giriş cümlesi olarak görünür.'),
                    RichEditor::make("detail.{$l}")->label('Uzun anlatım (Portre sayfası)')
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h3', 'blockquote', 'bulletList'], ['undo', 'redo']]),
                    Textarea::make("quote.{$l}")->label('Öne çıkan alıntı (isteğe bağlı)')->rows(2)->maxLength(300)
                        ->helperText('Bölümün içinde büyük italik harflerle öne çıkar. *kelime* vurgulu görünür.'),
                ], 'timeline'),
                TextInput::make('quote_by')->label('Alıntı kime ait?')->placeholder('Yelda Cumalıoğlu, Sabah Pazar · 2015')->maxLength(120),
            ]),
            Section::make('Ana fotoğraf')->description('Kırpılmadan, kendi oranında gösterilir. Dikey ya da yatay olabilir.')->schema([
                Grid::make(3)->schema([
                    SpatieMediaLibraryFileUpload::make('image')->label('Fotoğraf')->collection('image')->image()->imageEditor()
                        ->maxSize(20480)->columnSpan(1),
                    Grid::make(1)->schema([
                        Localized::tabs(fn (string $l) => [
                            TextInput::make("image_caption.{$l}")->label('Fotoğraf açıklaması')->placeholder('Dışişleri yıllarından bir hatıra')->maxLength(120),
                        ], 'image_caption'),
                        Grid::make(2)->schema([
                            TextInput::make('image_meta')->label('Yer / yıl')->placeholder('Ankara, 1998')->maxLength(80),
                            Select::make('layout')->label('Fotoğrafın yeri')->default('auto')->selectablePlaceholder(false)->options([
                                'auto' => 'Otomatik (sırayla sağ / sol)',
                                'left' => 'Solda',
                                'right' => 'Sağda',
                            ]),
                        ]),
                    ])->columnSpan(2),
                ]),
            ]),
            Section::make('Ek fotoğraflar')->description('Ana fotoğrafın altında küçük bir şerit olarak görünür; tıklanınca büyük açılır. Sürükleyerek sıralayabilirsiniz.')
                ->collapsible()->schema([
                    Repeater::make('gallery')->hiddenLabel()->schema([
                        FileUpload::make('image')->label('Fotoğraf')->image()->imageEditor()->required()
                            ->disk('public')->directory('story')->maxSize(20480)->imageResizeMode('contain')
                            ->imageResizeTargetWidth('2400')->imageResizeTargetHeight('2400')->imageResizeUpscale(false),
                        TextInput::make('caption.tr')->label('Açıklama (TR)')->maxLength(120),
                        TextInput::make('caption.en')->label('Açıklama (EN)')->maxLength(120),
                    ])->columns(3)->reorderable()->collapsible()->maxItems(8)->defaultItems(0)
                        ->itemLabel(fn (array $state) => ($state['caption']['tr'] ?? null) ?: 'Fotoğraf')
                        ->addActionLabel('Fotoğraf ekle'),
                ]),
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
