<?php

namespace App\Filament\Resources\Activities;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'islem-gunlugu';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $modelLabel = 'işlem';

    protected static ?string $pluralModelLabel = 'İşlem günlüğü';

    protected static ?int $navigationSort = 9;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('causer.name')->label('Kullanıcı')->placeholder('Sistem'),
            TextEntry::make('event')->label('İşlem'),
            TextEntry::make('subject_type')->label('İçerik')->formatStateUsing(fn ($state) => class_basename((string) $state)),
            TextEntry::make('created_at')->label('Zaman')->dateTime('d.m.Y H:i:s'),
            KeyValueEntry::make('changes_new')->label('Yeni değerler')->columnSpanFull()
                ->getStateUsing(fn ($record) => collect($record->attribute_changes['attributes'] ?? $record->properties['attributes'] ?? [])
                    ->map(fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE))->all()),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Zaman')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('causer.name')->label('Kullanıcı')->placeholder('Sistem'),
                TextColumn::make('event')->label('İşlem')->badge()->formatStateUsing(fn ($state) => ['created' => 'Oluşturdu', 'updated' => 'Güncelledi', 'deleted' => 'Sildi'][$state] ?? $state)
                    ->color(fn ($state) => ['created' => 'success', 'updated' => 'info', 'deleted' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('subject_type')->label('İçerik türü')->formatStateUsing(fn ($state) => class_basename((string) $state)),
                TextColumn::make('subject_id')->label('No'),
            ])
            ->filters([SelectFilter::make('event')->label('İşlem')->options(['created' => 'Oluşturma', 'updated' => 'Güncelleme', 'deleted' => 'Silme'])])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivities::route('/')];
    }
}
