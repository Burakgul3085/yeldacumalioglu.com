<?php

namespace App\Filament\Resources\ArchiveItems;

use App\Filament\Support\Localized;
use App\Models\ArchiveItem;
use App\Models\Tag;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ArchiveItemResource extends Resource
{
    protected static ?string $model = ArchiveItem::class;

    protected static ?string $slug = 'arsiv';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static string|\UnitEnum|null $navigationGroup = 'Dijital arşiv';

    protected static ?string $modelLabel = 'arşiv öğesi';

    protected static ?string $pluralModelLabel = 'Arşiv öğeleri';

    protected static ?int $navigationSort = 1;

    public static function visibilityField(): ToggleButtons
    {
        return ToggleButtons::make('visibility')->label('Kimler görebilir?')
            ->options(ArchiveItem::VISIBILITIES)
            ->icons(['public' => 'heroicon-o-globe-alt', 'unlisted' => 'heroicon-o-link', 'private' => 'heroicon-o-lock-closed'])
            ->colors(['public' => 'success', 'unlisted' => 'warning', 'private' => 'danger'])
            ->default('public')->inline()->required()
            ->helperText('Gizli bağlantı: listelerde görünmez, yalnızca bağlantıyı paylaştığınız kişi açabilir. Sadece ben: yalnızca panele giriş yapanlar görür.');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Group::make()->columnSpan(2)->schema([
                    Section::make('Dosyalar')->schema([
                        SpatieMediaLibraryFileUpload::make('files')->hiddenLabel()->collection('files')
                            ->multiple()->reorderable()->openable()->downloadable()->previewable()
                            ->visibility('private')
                            ->maxSize(204800)
                            ->helperText('Fotoğraf, PDF, ses veya video. Dosyalar herkese açık klasörde tutulmaz; görünürlük ayarına göre sunulur. PDF\'lerin metni otomatik olarak aranabilir hale getirilir.'),
                    ]),
                    Section::make('Açıklama')->schema([
                        Localized::tabs(fn (string $l, bool $d) => [
                            TextInput::make("title.{$l}")->label('Başlık')->required($d),
                            RichEditor::make("description.{$l}")->label('Hikâyesi / açıklama')->toolbarButtons([['bold', 'italic', 'link'], ['bulletList'], ['undo', 'redo']]),
                        ], 'archive'),
                    ]),
                    Section::make('Kaynak ve haklar')->collapsed()->schema([
                        Grid::make(2)->schema([
                            TextInput::make('source')->label('Kaynak')->placeholder('Sabah Pazar, kişisel arşiv…'),
                            TextInput::make('source_url')->label('Kaynak adresi')->url(),
                            TextInput::make('credit')->label('Fotoğraf / telif notu'),
                            TextInput::make('embed_url')->label('Video bağlantısı (YouTube/Vimeo)')->url(),
                        ]),
                        Textarea::make('extracted_text')->label('Belge metni (arama için)')->rows(4)->helperText('PDF yüklendiğinde otomatik dolar; düzeltebilirsiniz.'),
                    ]),
                ]),
                Group::make()->schema([
                    Section::make('Görünürlük')->schema([
                        static::visibilityField(),
                        Toggle::make('is_featured')->label('Ana sayfada öne çıkar'),
                        TextInput::make('share_link')->label('Paylaşım bağlantısı')->readOnly()->dehydrated(false)
                            ->visible(fn (?ArchiveItem $record, Get $get) => $record && $get('visibility') === 'unlisted' && $record->share_token)
                            ->formatStateUsing(fn (?ArchiveItem $record) => $record?->share_token ? route('tr.archive.show', ['item' => $record->slug, 'k' => $record->share_token]) : null),
                    ]),
                    Section::make('Künye')->schema([
                        Select::make('type')->label('Tür')->options(ArchiveItem::TYPES)->default('photo')->required(),
                        DatePicker::make('date')->label('Tarih'),
                        Select::make('date_precision')->label('Tarih kesinliği')->options(ArchiveItem::PRECISIONS)->default('day'),
                        TextInput::make('location')->label('Yer')->placeholder('İstanbul'),
                        TextInput::make('slug')->label('Adres (slug)')->unique(ignoreRecord: true),
                    ]),
                    Section::make('İlişkiler')->schema([
                        Select::make('collections')->label('Koleksiyonlar')->relationship('collections', 'slug')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->t('title'))->multiple()->preload(),
                        Select::make('people')->label('Fotoğraftaki / ilgili kişiler')->relationship('people', 'name')->multiple()->preload()->searchable(),
                        Select::make('tags')->label('Etiketler')->relationship('tags', 'slug', fn ($query) => $query->where('type', 'archive'))
                            ->getOptionLabelFromRecordUsing(fn (Tag $t) => $t->t('name'))->multiple()->preload()
                            ->createOptionForm([TextInput::make('name.tr')->label('Etiket')->required(), TextInput::make('name.en')->label('İngilizcesi')])
                            ->createOptionUsing(fn (array $data) => Tag::create(['type' => 'archive', 'name' => $data['name']])->id),
                    ]),
                ]),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['media', 'collections']))
            ->columns([
                ViewColumn::make('preview')->label('')->view('filament.columns.archive-preview'),
                Localized::column('title', 'Başlık')->weight('bold')->description(fn (ArchiveItem $r) => $r->collections->map->t('title')->join(', ')),
                TextColumn::make('type')->label('Tür')->badge()->formatStateUsing(fn ($state) => ArchiveItem::TYPES[$state] ?? $state),
                TextColumn::make('date')->label('Tarih')->sortable()->formatStateUsing(fn ($state, ArchiveItem $r) => $r->dateLabel()),
                TextColumn::make('visibility')->label('Görünürlük')->badge()
                    ->formatStateUsing(fn ($state) => ArchiveItem::VISIBILITIES[$state] ?? $state)
                    ->color(fn ($state) => ['public' => 'success', 'unlisted' => 'warning', 'private' => 'danger'][$state] ?? 'gray'),
                ToggleColumn::make('is_featured')->label('Öne çıkan'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tür')->options(ArchiveItem::TYPES),
                SelectFilter::make('visibility')->label('Görünürlük')->options(ArchiveItem::VISIBILITIES),
                SelectFilter::make('collections')->label('Koleksiyon')->relationship('collections', 'slug')->getOptionLabelFromRecordUsing(fn ($record) => $record->t('title')),
            ])
            ->recordActions([
                Action::make('view')->label('')->tooltip('Sitede gör')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (ArchiveItem $r) => route('tr.archive.show', array_filter(['item' => $r->slug, 'k' => $r->visibility === 'unlisted' ? $r->share_token : null])))->openUrlInNewTab(),
                EditAction::make(), DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('visibility')->label('Görünürlüğü değiştir')->icon('heroicon-o-eye')
                        ->schema([static::visibilityField()])
                        ->action(function (Collection $records, array $data) {
                            $records->each(fn ($record) => $record->update(['visibility' => $data['visibility']]));
                            Notification::make()->title('Görünürlük güncellendi')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('collect')->label('Koleksiyona ekle')->icon('heroicon-o-folder-plus')
                        ->schema([Select::make('collection_ids')->label('Koleksiyonlar')->multiple()->required()
                            ->options(fn () => \App\Models\ArchiveCollection::all()->mapWithKeys(fn ($c) => [$c->id => $c->t('title')]))])
                        ->action(fn (Collection $records, array $data) => $records->each(fn ($record) => $record->collections()->syncWithoutDetaching($data['collection_ids'])))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) ArchiveItem::count() ?: null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArchiveItems::route('/'),
            'create' => CreateArchiveItem::route('/create'),
            'edit' => EditArchiveItem::route('/{record}/edit'),
        ];
    }
}
