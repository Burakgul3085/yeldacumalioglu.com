<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Redirect::class;

    protected static ?string $slug = 'yonlendirmeler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $modelLabel = 'yönlendirme';

    protected static ?string $pluralModelLabel = 'Yönlendirmeler';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from_path')->label('Eski adres')->placeholder('/eski-sayfa')->required()->unique(ignoreRecord: true),
            TextInput::make('to_url')->label('Yeni adres')->placeholder('/kitaplar veya https://…')->required(),
            Select::make('status_code')->label('Tür')->options([301 => '301 — Kalıcı', 302 => '302 — Geçici'])->default(301)->required(),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label('Eski')->searchable(),
                TextColumn::make('to_url')->label('Yeni')->searchable(),
                TextColumn::make('status_code')->visibleFrom('md')->label('Kod')->badge(),
                TextColumn::make('hits')->visibleFrom('md')->label('Kullanım')->sortable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRedirects::route('/')];
    }
}
