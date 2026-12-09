<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class MenuItemResource extends Resource
{
    use PanelResource;

    protected static ?string $model = MenuItem::class;

    protected static ?string $slug = 'menuler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $modelLabel = 'menü öğesi';

    protected static ?string $pluralModelLabel = 'Menüler';

    protected static ?string $navigationLabel = 'Menü sırası';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::text('label', 'Görünen ad', required: true),
            Grid::make(3)->schema([
                Select::make('location')->label('Konum')->options(MenuItem::LOCATIONS)->default('header')->required()
                    ->helperText('Üst menü sayfanın başında görünür. Alt menü bağlantıları alt bilgideki İçindekiler’e eklenir; listede zaten olan bir sayfaya giden bağlantı tekrar gösterilmez.'),
                Select::make('parent_id')->label('Üst öğe')->relationship('parent', 'id', fn ($query) => $query->whereNull('parent_id'))
                    ->getOptionLabelFromRecordUsing(fn (MenuItem $r) => $r->t('label')),
                Select::make('link_type')->label('Bağlantı türü')->options(['route' => 'Site bölümü', 'page' => 'Oluşturulan sayfa', 'url' => 'Dış adres'])->default('route')->live()->required(),
            ]),
            Select::make('route_name')->label('Site bölümü')->options(MenuItem::ROUTES)->visible(fn (Get $get) => $get('link_type') === 'route'),
            Select::make('page_id')->label('Sayfa')->options(fn () => Page::query()->get()->mapWithKeys(fn ($p) => [$p->id => $p->t('title')]))->visible(fn (Get $get) => $get('link_type') === 'page'),
            TextInput::make('url')->label('Adres')->url()->visible(fn (Get $get) => $get('link_type') === 'url'),
            Grid::make(2)->schema([
                Toggle::make('new_tab')->label('Yeni sekmede aç'),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->defaultGroup(Group::make('location')->label('Konum')->getTitleFromRecordUsing(fn ($record) => MenuItem::LOCATIONS[$record->location] ?? $record->location))
            ->columns([
                Localized::column('label', 'Ad')->description(fn (MenuItem $r) => $r->parent ? '↳ '.$r->parent->t('label') : null),
                TextColumn::make('link_type')->visibleFrom('md')->label('Bağlantı')->formatStateUsing(fn ($state, MenuItem $r) => match ($state) {
                    'route' => MenuItem::ROUTES[$r->route_name] ?? $r->route_name,
                    'page' => 'Sayfa: '.$r->page?->t('title'),
                    default => $r->url,
                })->color('gray'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([SelectFilter::make('location')->label('Konum')->options(MenuItem::LOCATIONS)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMenuItems::route('/')];
    }
}
