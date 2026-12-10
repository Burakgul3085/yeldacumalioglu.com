<?php

namespace App\Filament\Resources\Imprints;

use App\Filament\Forms\TextListInput;
use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Imprint;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ImprintResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Imprint::class;

    protected static ?string $slug = 'yayinevleri';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static string|\UnitEnum|null $navigationGroup = Nav::IMPRINTS;

    protected static ?string $modelLabel = 'yayınevi';

    protected static ?string $pluralModelLabel = 'Yayınevleri';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kimlik')->schema([
                Grid::make(4)->schema([
                    TextInput::make('name')->label('Yayınevi adı')->required()->columnSpan(2),
                    TextInput::make('short_name')->label('Kitap sırtındaki ad')->helperText('Boşsa tam ad yazılır.'),
                    TextInput::make('founded_year')->label('Kuruluş yılı'),
                    TextInput::make('slug')->label('Sayfa adresi')->helperText('Boş bırakırsanız başlıktan kendiliğinden oluşur; boşluk ve Türkçe harfler otomatik düzeltilir.')->unique(ignoreRecord: true),
                    TextInput::make('editor')->label('Genel yayın yönetmeni'),
                    TextInput::make('website')->label('Web sitesi')->webAddress()->columnSpan(2),
                ]),
            ]),
            Section::make('Raf görünümü')->description('Ana sayfadaki kitap rafında bu yayınevinin kitap sırtı.')->schema([
                Grid::make(3)->schema([
                    ColorPicker::make('color')->label('Sırt rengi')->required(),
                    ColorPicker::make('text_color')->label('Yazı rengi')->required(),
                    TextInput::make('spine_height')->label('Sırt yüksekliği')->numeric()->minValue(90)->maxValue(160)->default(130)->helperText('90–160 arası'),
                    TextInput::make('spine_width')->label('Kitap kalınlığı')->numeric()->minValue(44)->maxValue(90)->default(62)->helperText('44–90 piksel'),
                    Select::make('binding')->label('Cilt dokusu')->required()->default('cloth')
                        ->options(['cloth' => 'Kumaş cilt', 'leather' => 'Deri cilt', 'paper' => 'Kâğıt / mat']),
                    Select::make('foil')->label('Başlık baskısı')->required()->default('gold')
                        ->options(['gold' => 'Altın varak', 'silver' => 'Gümüş varak', 'blind' => 'Kör baskı (renksiz kabartma)']),
                ]),
            ])->description('Ana sayfadaki 3D rafta bu yayınevinin kitabı. Kapakta yayınevi logosu görünür.'),
            Section::make('Metinler')->schema([
                Localized::tabs(fn (string $l) => [
                    TextListInput::make("tagline.{$l}", ' · ')->label('Alanları')
                        ->helperText('Her alanı yazıp Enter’a basın (ör. Edebiyat, Araştırma, Anı). Yayınevinin sayfasında ayrı etiketler olarak görünür.'),
                    RichEditor::make("description.{$l}")->label('Kısa tanıtım')->toolbarButtons([['bold', 'italic', 'link']]),
                    RichEditor::make("story.{$l}")->label('Yayınevinin hikâyesi (detay sayfası)'),
                ], 'imprint'),
            ]),
            Section::make('Görseller')->columns(3)->schema([
                SpatieMediaLibraryFileUpload::make('logo')->label('Logo (açık zemin)')->collection('logo')->image()
                    ->extraAttributes(['class' => 'yc-upload-light']), // önizleme açık zeminde
                SpatieMediaLibraryFileUpload::make('logo_dark')->label('Logo (koyu zemin)')->collection('logo_dark')->image(),
                SpatieMediaLibraryFileUpload::make('cover')->label('Kapak görseli')->collection('cover')->image()->imageEditor(),
            ]),
            Section::make('Sosyal medya')->collapsed()->schema([
                Repeater::make('socials')->hiddenLabel()->schema([
                    Select::make('platform')->label('Platform')->options(self::platforms())->required(),
                    TextInput::make('url')->label('Adres')->webAddress()->required(),
                ])->columns(2)->defaultItems(0)->addActionLabel('Hesap ekle'),
            ]),
            Toggle::make('is_active')->label('Sitede göster')->default(true),
            Localized::seoSection(),
        ])->columns(1);
    }

    public static function platforms(): array
    {
        return ['instagram' => 'Instagram', 'x' => 'X (Twitter)', 'facebook' => 'Facebook', 'youtube' => 'YouTube',
            'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'spotify' => 'Spotify', 'web' => 'Web'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ColorColumn::make('color')->visibleFrom('md')->label(''),
                SpatieMediaLibraryImageColumn::make('logo')->visibleFrom('md')->collection('logo')->label('Logo'),
                TextColumn::make('name')->label('Yayınevi')->searchable()->weight('bold'),
                TextColumn::make('founded_year')->visibleFrom('md')->label('Kuruluş'),
                TextColumn::make('books_count')->visibleFrom('md')->counts('books')->label('Kitap'),
                ToggleColumn::make('is_active')->label('Sitede'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\BooksRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImprints::route('/'),
            'create' => CreateImprint::route('/create'),
            'edit' => EditImprint::route('/{record}/edit'),
        ];
    }
}
