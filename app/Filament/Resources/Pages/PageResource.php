<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PageBlocks;
use App\Filament\Support\PanelResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PageResource extends Resource
{
    use PanelResource;

    /** Ana sayfanın düzenleme ekranı mı? (menüde o zaman yalnızca "Ana sayfa" seçili görünür) */
    public static function isEditingHome(): bool
    {
        return request()->routeIs(static::getRouteBaseName().'.edit')
            && (string) request()->route('record') === (string) Page::homePage()?->getRouteKey();
    }

    public static function getNavigationItems(): array
    {
        return array_map(
            fn (NavigationItem $item) => $item->isActiveWhen(fn () => request()->routeIs(static::getNavigationItemActiveRoutePattern()) && ! static::isEditingHome()),
            parent::getNavigationItems(),
        );
    }

    protected static ?string $model = Page::class;

    protected static ?string $slug = 'sayfalar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $modelLabel = 'sayfa';

    protected static ?string $pluralModelLabel = 'Sayfalar';

    protected static ?string $navigationLabel = 'Ek sayfalar';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sayfa')->schema([
                Localized::text('title', 'Sayfa adı', required: true),
                Grid::make(4)->schema([
                    TextInput::make('slug')->label('Adres (slug)')->helperText('Boş bırakılırsa otomatik oluşur.')->unique(ignoreRecord: true),
                    Select::make('template')->label('Şablon')->options(Page::TEMPLATES)->default('default')->required(),
                    DateTimePicker::make('published_at')->label('Yayın zamanı')->helperText('İleri tarih verirseniz o an yayına girer.'),
                    Toggle::make('is_published')->label('Yayında')->default(true)->inline(false),
                ]),
            ]),
            Section::make('İçerik blokları')
                ->description('Blokları sürükleyerek sıralayın; her bloğu ayrı ayrı gizleyebilirsiniz.')
                ->schema([PageBlocks::make()]),
            Localized::seoSection(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                Localized::column('title', 'Sayfa'),
                TextColumn::make('slug')->visibleFrom('md')->label('Adres')->prefix('/')->color('gray'),
                TextColumn::make('template')->visibleFrom('md')->label('Şablon')->badge()->formatStateUsing(fn ($state) => Page::TEMPLATES[$state] ?? $state),
                ToggleColumn::make('is_published')->label('Yayında'),
                TextColumn::make('updated_at')->visibleFrom('md')->label('Güncellendi')->since()->sortable(),
            ])
            // satıra tıklayınca düzenleme açılır ("Görüntüle" düğmesi siteyi yeni sekmede açar)
            ->recordUrl(fn (Page $r) => static::getUrl('edit', ['record' => $r]))
            ->recordActions([
                Action::make('view')->label('Görüntüle')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Page $r) => $r->template === 'home' ? url('/') : route('tr.page', $r->slug))->openUrlInNewTab(),
                EditAction::make(),
                ReplicateAction::make()->label('Kopyala')->beforeReplicaSaved(fn (Page $replica) => [$replica->slug = null, $replica->is_published = false]),
                // ana sayfa kaydı silinemez: silinirse sitenin ana sayfası boş kalırdı
                DeleteAction::make()->hidden(fn (Page $r) => $r->is(Page::homePage())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
