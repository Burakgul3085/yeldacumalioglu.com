<?php

namespace App\Filament\Resources\Quotes;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Quote;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class QuoteResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Quote::class;

    protected static ?string $slug = 'sozler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|\UnitEnum|null $navigationGroup = Nav::PORTRE;

    protected static ?string $modelLabel = 'söz';

    protected static ?string $pluralModelLabel = 'Sözler';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Localized::tabs(fn (string $l, bool $d) => [
                EmphasisInput::make("text.{$l}")->label('Söz')->required($d)->multiline()->gold()
                    ->placeholder('Benim rakibim diğer yayınevleri değil, *cehalet.*')
                    ->hint('Vurgu: kelimeyi seçip ✦ Vurgula’ya basın (sitede altın renkte görünür)'),
            ], 'quote'),
            Grid::make(3)->schema([
                TextInput::make('source')->label('Kaynak')->placeholder('Sabah Pazar'),
                TextInput::make('year')->label('Yıl')->placeholder('2015'),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                Localized::column('text', 'Söz')->formatStateUsing(fn ($state, Quote $r) => str_replace('*', '', (string) $r->t('text'))),
                TextColumn::make('source')->label('Kaynak')->description(fn (Quote $r) => $r->year),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageQuotes::route('/')];
    }
}
