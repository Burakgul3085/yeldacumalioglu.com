<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Post;
use App\Models\Tag;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PostResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Post::class;

    protected static ?string $slug = 'yazilar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';

    protected static string|\UnitEnum|null $navigationGroup = Nav::WRITINGS;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'yazı';

    protected static ?string $pluralModelLabel = 'Yazılar';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                Group::make()->columnSpan(2)->schema([
                    Localized::tabs(fn (string $l, bool $d) => [
                        TextInput::make("title.{$l}")->label('Başlık')->required($d),
                        Textarea::make("excerpt.{$l}")->label('Spot / özet')->rows(2),
                        RichEditor::make("body.{$l}")->label('Yazı')
                            ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('posts')
                            ->extraInputAttributes(['style' => 'min-height: 28rem']),
                    ], 'post'),
                ]),
                Group::make()->schema([
                    Section::make('Yayın')->schema([
                        DateTimePicker::make('published_at')->label('Yayın tarihi')->default(now()),
                        Toggle::make('is_published')->label('Yayında')->default(true),
                        Toggle::make('is_featured')->label('Öne çıkan'),
                        TextInput::make('slug')->label('Adres (slug)')->unique(ignoreRecord: true),
                    ]),
                    Section::make('Kapak')->schema([
                        SpatieMediaLibraryFileUpload::make('cover')->hiddenLabel()->collection('cover')->image()->imageEditor(),
                    ]),
                    Section::make('Sınıflandırma')->schema([
                        TextInput::make('category')->label('Kategori')->datalist(['Deneme', 'Portre', 'Yayıncılık', 'Okuma', 'Anı']),
                        Select::make('tags')->label('Etiketler')->relationship('tags', 'slug', fn ($query) => $query->where('type', 'post'))
                            ->getOptionLabelFromRecordUsing(fn (Tag $t) => $t->t('name'))->multiple()->preload()
                            ->createOptionForm([TextInput::make('name.tr')->label('Etiket')->required(), TextInput::make('name.en')->label('İngilizcesi')])
                            ->createOptionUsing(fn (array $data) => Tag::create(['type' => 'post', 'name' => $data['name']])->id),
                    ]),
                    Section::make('İlk yayımlandığı yer')->collapsed()->schema([
                        TextInput::make('source_name')->label('Yayın organı')->placeholder('Onedio'),
                        TextInput::make('source_url')->label('Adres')->url(),
                    ]),
                ]),
            ]),
            Localized::seoSection(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')->collection('cover')->conversion('thumb')->label(''),
                Localized::column('title', 'Başlık')->weight('bold'),
                TextColumn::make('category')->visibleFrom('md')->label('Kategori')->badge()->color('gray'),
                TextColumn::make('published_at')->visibleFrom('md')->label('Yayın')->date('d.m.Y')->sortable(),
                ToggleColumn::make('is_featured')->visibleFrom('md')->label('Öne çıkan'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            // satıra tıklayınca düzenleme açılır ("Görüntüle" düğmesi siteyi yeni sekmede açar)
            ->recordUrl(fn (Post $r) => static::getUrl('edit', ['record' => $r]))
            ->recordActions([
                Action::make('view')->label('Görüntüle')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Post $r) => route('tr.writings.show', $r->slug))->openUrlInNewTab(),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
