<?php

namespace App\Filament\Resources\Books;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Filament\Support\TagField;
use App\Models\Book;
use App\Models\Person;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class BookResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Book::class;

    protected static ?string $slug = 'kitaplar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = Nav::IMPRINTS;

    protected static ?string $modelLabel = 'kitap';

    protected static ?string $pluralModelLabel = 'Kitaplar';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    /** "Kendi kitapları" süzgecinin adresi: Kalemimden menüsündeki kısayol bu listeyi açar. */
    public static function ownBooksUrl(): string
    {
        return static::getUrl('index', ['filters' => ['is_own' => ['value' => 1]]]);
    }

    protected static function isShowingOwnBooks(): bool
    {
        return request()->routeIs(static::getRouteBaseName().'.index') && (string) request()->input('filters.is_own.value') === '1';
    }

    /**
     * Kitaplar Yayınevleri altında; "kendi kitabı" işaretlileri Kalemimden sayfasında da göründüğü için
     * aynı liste süzülmüş hâliyle Kalemimden altında da açılır.
     */
    public static function getNavigationItems(): array
    {
        return [
            ...array_map(
                fn (NavigationItem $item) => $item->isActiveWhen(fn () => request()->routeIs(static::getNavigationItemActiveRoutePattern()) && ! static::isShowingOwnBooks()),
                parent::getNavigationItems(),
            ),
            NavigationItem::make('Kendi kitapları')
                ->group(Nav::WRITINGS)->sort(2)->icon('heroicon-o-bookmark')
                ->url(fn () => static::ownBooksUrl())
                ->isActiveWhen(fn () => static::isShowingOwnBooks()),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Group::make()->columnSpan(2)->schema([
                    Section::make('Künye')->schema([
                        Grid::make(2)->schema([
                            TextInput::make('title')->label('Kitap adı')->required()->columnSpan(2),
                            TextInput::make('subtitle')->label('Alt başlık'),
                            TextInput::make('original_title')->label('Özgün adı (çeviriyse)'),
                            Select::make('imprint_id')->label('Yayınevi')->relationship('imprint', 'name')->preload()->searchable()
                                // yayınevinin "Kitapları" sekmesinden gelindiyse o yayınevi seçili gelir
                                ->default(fn () => request()->integer('yayinevi') ?: null)
                                // kendi kitabı değilse yayınevi şart: aksi hâlde kitap sitede hiçbir rafta görünmez
                                ->required(fn (Get $get) => ! $get('is_own'))
                                ->validationMessages(['required' => 'Yayınevi seçin ya da kitabı "Yelda Cumalıoğlu\'nun kendi kitabı" olarak işaretleyin; yoksa kitap sitede görünmez.'])
                                ->helperText('Kitap, bu yayınevinin sayfasındaki rafta görünür.'),
                            TextInput::make('isbn')->label('ISBN'),
                            DatePicker::make('published_on')->label('Yayın tarihi'),
                            TextInput::make('edition')->label('Baskı')->placeholder('10. baskı'),
                            TextInput::make('page_count')->label('Sayfa sayısı')->numeric(),
                            TextInput::make('format')->label('Format')->placeholder('Karton kapak, 13,5×21 cm'),
                        ]),
                    ]),
                    Section::make('Yazar, çevirmen, çizer')->schema([
                        Repeater::make('contributors')->relationship()->hiddenLabel()->orderColumn('sort')
                            ->schema([
                                Select::make('person_id')->label('Kişi')->options(fn () => Person::query()->orderBy('name')->pluck('name', 'id'))->searchable()->required()
                                    // kişiler ayrı bir listede yönetilmez: yeni kişi (+) ve ad düzeltme (kalem) burada
                                    ->createOptionForm([TextInput::make('name')->label('Ad soyad')->required()->maxLength(120)])
                                    ->createOptionUsing(fn (array $data) => Person::create($data)->id)
                                    ->editOptionForm([TextInput::make('name')->label('Ad soyad')->required()->maxLength(120)
                                        ->helperText('Ad, bu kişinin geçtiği bütün kitaplarda ve fotoğraflarda değişir.')])
                                    ->fillEditOptionActionFormUsing(fn ($state) => ['name' => Person::find($state)?->name])
                                    ->updateOptionUsing(fn (array $data, $state) => Person::find($state)?->update(['name' => $data['name']])),
                                Select::make('role')->label('Rol')->options(Person::ROLES)->default('author')->required(),
                            ])->columns(2)->defaultItems(1)->addActionLabel('Kişi ekle'),
                    ]),
                    Section::make('Tanıtım')->schema([
                        Localized::tabs(fn (string $l) => [
                            RichEditor::make("description.{$l}")->label('Arka kapak / tanıtım yazısı'),
                            Textarea::make("excerpt.{$l}")->label('Kitaptan alıntı')->rows(3),
                            RichEditor::make("story.{$l}")->label('Kitabın hikâyesi (kitap sayfasında uzun anlatım)')
                                ->helperText('Kitap nasıl doğdu, neyi anlatıyor, yazar onun için ne söyledi? Ara başlık ve alıntı kullanabilirsiniz. Yalnızca kitabın kendi sayfasında, künyenin altında görünür.'),
                        ], 'book'),
                    ]),
                    Section::make('Satın alma bağlantıları')->schema([
                        Repeater::make('purchase_links')->hiddenLabel()->schema([
                            TextInput::make('label')->label('Mağaza')->placeholder('Destek Dükkan')->required(),
                            TextInput::make('url')->label('Adres')->webAddress()->required(),
                        ])->columns(2)->defaultItems(0)->addActionLabel('Mağaza ekle'),
                    ]),
                ]),
                Group::make()->schema([
                    Section::make('Yayın')->schema([
                        Toggle::make('is_published')->label('Sitede yayında')->default(true),
                        Toggle::make('is_featured')->label('Öne çıkan'),
                        Toggle::make('is_own')->label('Yelda Cumalıoğlu\'nun kendi kitabı')->live()->helperText('"Kalemimden" bölümünde gösterilir.'),
                        TextInput::make('slug')->label('Sayfa adresi')->helperText('Boş bırakırsanız başlıktan kendiliğinden oluşur; boşluk ve Türkçe harfler otomatik düzeltilir.')->unique(ignoreRecord: true),
                    ]),
                    Section::make('Kapak')->schema([
                        SpatieMediaLibraryFileUpload::make('cover')->label('Ön kapak')->collection('cover')->image()->imageEditor(),
                        SpatieMediaLibraryFileUpload::make('back_cover')->label('Arka kapak')->collection('back_cover')->image(),
                        ColorPicker::make('cover_color')->label('Kapak rengi (kapak görseli yoksa)'),
                    ]),
                    Section::make('Türler')->schema([
                        TagField::make('genre', 'Kitabın türleri', 'Tür adı')
                            ->helperText('Kitap sayfasında görünür. Listede yoksa + ile ekleyin.'),
                    ]),
                ]),
            ]),
            Localized::seoSection(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_on', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')->collection('cover')->conversion('thumb')->label('')->height(56),
                TextColumn::make('title')->label('Kitap')->searchable()->sortable()->weight('bold')
                    ->description(fn (Book $r) => $r->people->where('pivot.role', 'author')->pluck('name')->join(', ')),
                TextColumn::make('imprint.name')->visibleFrom('md')->label('Yayınevi')->badge()->color('gray'),
                TextColumn::make('published_on')->visibleFrom('md')->label('Yayın')->date('Y')->sortable(),
                TextColumn::make('isbn')->label('ISBN')->toggleable(isToggledHiddenByDefault: true)->searchable(),
                ToggleColumn::make('is_featured')->visibleFrom('md')->label('Öne çıkan'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['people', 'imprint', 'media']))
            ->filters([
                SelectFilter::make('imprint_id')->label('Yayınevi')->relationship('imprint', 'name'),
                TernaryFilter::make('is_own')->label('Kendi kitapları'),
                TernaryFilter::make('is_featured')->label('Öne çıkan'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBooks::route('/'),
            'create' => CreateBook::route('/create'),
            'edit' => EditBook::route('/{record}/edit'),
        ];
    }
}
