<?php

namespace App\Filament\Resources\Messages;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Message;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

class MessageResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Message::class;

    protected static ?string $slug = 'mesajlar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|\UnitEnum|null $navigationGroup = Nav::CONTACT;

    protected static ?string $modelLabel = 'mesaj';

    protected static ?string $pluralModelLabel = 'Gelen mesajlar';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Message::unread()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextEntry::make('name')->label('Gönderen'),
                TextEntry::make('email')->label('E-posta')->copyable()->url(fn ($record) => 'mailto:'.$record->email),
                TextEntry::make('phone')->label('Telefon')->placeholder('—'),
                TextEntry::make('organization')->label('Kurum')->placeholder('—'),
                TextEntry::make('topic')->label('Konu')->badge(),
                TextEntry::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i'),
            ]),
            TextEntry::make('body')->label('Mesaj')->columnSpanFull()->prose(),
            TextEntry::make('consent_at')->label('KVKK onayı')->dateTime('d.m.Y H:i')->placeholder('—'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->whereNull('archived_at'))
            ->recordClasses(fn (Message $r) => $r->read_at ? null : 'font-semibold')
            ->columns([
                TextColumn::make('name')->label('Gönderen')->searchable()->description(fn (Message $r) => $r->email),
                TextColumn::make('topic')->visibleFrom('md')->label('Konu')->badge()->color('gray'),
                TextColumn::make('body')->visibleFrom('md')->label('Mesaj')->limit(70)->searchable(),
                TextColumn::make('created_at')->label('Tarih')->since()->sortable(),
            ])
            ->filters([Filter::make('unread')->label('Okunmamışlar')->query(fn ($query) => $query->whereNull('read_at'))])
            ->recordActions([
                ViewAction::make()->label('Oku')->after(fn (Message $r) => $r->read_at ?: $r->update(['read_at' => now()])),
                Action::make('reply')->label('Yanıtla')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                    ->url(fn (Message $r) => 'mailto:'.$r->email.'?subject='.rawurlencode('Yanıt: '.$r->topic)),
                Action::make('archive')->label('Arşivle')->icon('heroicon-o-archive-box-arrow-down')->color('gray')
                    ->action(fn (Message $r) => $r->update(['archived_at' => now(), 'read_at' => $r->read_at ?? now()])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessages::route('/')];
    }
}
