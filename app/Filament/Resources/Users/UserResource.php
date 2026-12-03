<?php

namespace App\Filament\Resources\Users;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'kullanicilar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $modelLabel = 'kullanıcı';

    protected static ?string $pluralModelLabel = 'Kullanıcılar';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('name')->label('Ad soyad')->required(),
                TextInput::make('email')->label('E-posta')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('password')->label('Şifre')->password()->revealable()
                    ->rule(\Illuminate\Validation\Rules\Password::min(10)->mixedCase()->numbers())
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->helperText('Düzenlerken boş bırakırsanız değişmez.'),
                Select::make('roles')->label('Rol')->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => User::ROLES[$record->name] ?? $record->name)->preload()->required(),
                Toggle::make('is_active')->label('Giriş yapabilir')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Ad')->searchable()->weight('bold'),
                TextColumn::make('email')->label('E-posta')->searchable(),
                TextColumn::make('roles.name')->label('Rol')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state),
                ToggleColumn::make('is_active')->label('Aktif')->disabled(fn (User $r) => $r->id === auth()->id()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->hidden(fn (User $r) => $r->id === auth()->id())]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
