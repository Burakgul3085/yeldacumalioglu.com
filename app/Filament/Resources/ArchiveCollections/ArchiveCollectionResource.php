<?php

namespace App\Filament\Resources\ArchiveCollections;

use App\Filament\Resources\ArchiveCollections\RelationManagers\ItemsRelationManager;
use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\ArchiveCollection;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;

/** Arşiv = albümler. Her albümün fotoğrafları albüm sayfasının içinde yönetilir. */
class ArchiveCollectionResource extends Resource
{
    use PanelResource;

    protected static ?string $model = ArchiveCollection::class;

    protected static ?string $slug = 'albumler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|\UnitEnum|null $navigationGroup = Nav::ARCHIVE;

    protected static ?string $navigationLabel = 'Albümler';

    protected static ?string $modelLabel = 'albüm';

    protected static ?string $pluralModelLabel = 'Albümler';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['super-admin', 'editor', 'archivist']);
    }

    public static function visibilityField(): ToggleButtons
    {
        return ToggleButtons::make('visibility')->label('Kimler görebilir?')
            ->options(ArchiveCollection::VISIBILITIES)
            ->icons(['public' => 'heroicon-o-globe-alt', 'unlisted' => 'heroicon-o-link', 'private' => 'heroicon-o-lock-closed'])
            ->colors(['public' => 'success', 'unlisted' => 'warning', 'private' => 'danger'])
            ->default('public')->inline()->required()
            ->helperText('Herkese açık: Arşiv sayfasında görünür. Gizli bağlantı: listede görünmez, yalnızca bağlantıyı paylaştığınız kişi açar. Sadece ben: yalnızca panele giriş yapanlar görür.');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Localized::tabs(fn (string $l, bool $d) => [
                    TextInput::make("title.{$l}")->label('Albüm adı')->required($d)->maxLength(120)
                        ->placeholder($d ? 'Ör. Fuarlar ve imza günleri' : 'Book fairs and signings'),
                    RichEditor::make("description.{$l}")->label('Albümün hikâyesi')
                        ->helperText($d ? 'İki üç cümle yeterli; albüm sayfasının başında görünür.' : null)
                        ->toolbarButtons([['bold', 'italic', 'link'], ['undo', 'redo']]),
                ], 'collection'),
                static::visibilityField(),
                TextInput::make('share_link')->label('Paylaşım bağlantısı')->readOnly()->dehydrated(false)
                    ->visible(fn (?ArchiveCollection $record, Get $get) => $record?->share_token && $get('visibility') === 'unlisted')
                    ->formatStateUsing(fn (?ArchiveCollection $record) => $record?->share_token
                        ? route('tr.archive.collection', ['collection' => $record->slug, 'k' => $record->share_token]) : null)
                    ->helperText('Bu bağlantıyı paylaştığınız kişi albümü ve içindeki fotoğrafları görebilir.'),
                Section::make('Ayrıntılar (isteğe bağlı)')->collapsed()->compact()->schema([
                    TextInput::make('slug')->label('Sayfa adresi')->helperText('Boş bırakırsanız başlıktan kendiliğinden oluşur; boşluk ve Türkçe harfler otomatik düzeltilir.')->unique(ignoreRecord: true)
                        ->helperText('Boş bırakılırsa albüm adından oluşturulur.'),
                ]),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->modifyQueryUsing(fn ($query) => $query->with(['media', 'coverItem.media', 'visibleItems' => fn ($q) => $q->with('media')->limit(12)])
                ->withCount('items')->withMin('items as first_date', 'date')->withMax('items as last_date', 'date'))
            ->columns([
                ViewColumn::make('cover')->label('')->view('filament.columns.album-cover'),
                Localized::column('title', 'Albüm')->weight('bold')
                    ->description(fn (ArchiveCollection $r) => ArchiveCollection::spanOf([$r->first_date, $r->last_date])),
                TextColumn::make('items_count')->visibleFrom('md')->label('Kayıt')->alignCenter(),
                TextColumn::make('visibility')->label('Görünürlük')->badge()
                    ->formatStateUsing(fn ($state) => ArchiveCollection::VISIBILITIES[$state] ?? $state)
                    ->color(fn ($state) => ['public' => 'success', 'unlisted' => 'warning', 'private' => 'danger'][$state] ?? 'gray'),
            ])
            // satıra tıklayınca düzenleme açılır ("Görüntüle" düğmesi siteyi yeni sekmede açar)
            ->recordUrl(fn (ArchiveCollection $r) => static::getUrl('edit', ['record' => $r]))
            ->recordActions([
                Action::make('view')->label('')->tooltip('Sitede gör')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (ArchiveCollection $r) => route('tr.archive.collection', array_filter(['collection' => $r->slug, 'k' => $r->visibility === 'unlisted' ? $r->share_token : null])))
                    ->openUrlInNewTab(),
                EditAction::make()->label('Aç'),
                DeleteAction::make()->modalDescription('Albüm ve içindeki bütün fotoğraflar kalıcı olarak silinir.'),
            ])
            ->emptyStateIcon('heroicon-o-photo')
            ->emptyStateHeading('Henüz albüm yok')
            ->emptyStateDescription('İlk albümü oluşturun, sonra fotoğrafları içine sürükleyip bırakın. Arşiv sayfası ilk albüm yayımlandığında menüde görünür.');
    }

    public static function getRelations(): array
    {
        return [ItemsRelationManager::class];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) ArchiveCollection::count() ?: null;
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
