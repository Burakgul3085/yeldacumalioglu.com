<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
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
    use PanelResource;

    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'islem-gunlugu';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-finger-print';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $modelLabel = 'işlem';

    protected static ?string $pluralModelLabel = 'İşlem günlüğü';

    protected static ?int $navigationSort = 10;

    /** İçerik türü Türkçe: "Book" yerine "Kitap". Listede olmayan tür, sınıf adıyla görünür. */
    public const TYPE_LABELS = [
        'ArchiveCollection' => 'Albüm', 'ArchiveItem' => 'Arşiv kaydı', 'Book' => 'Kitap', 'BookContributor' => 'Kitap künyesi',
        'Event' => 'Etkinlik', 'Imprint' => 'Yayınevi', 'MenuItem' => 'Menü öğesi', 'Message' => 'Mesaj', 'Page' => 'Sayfa',
        'Person' => 'Kişi', 'Post' => 'Yazı', 'PressItem' => 'Basın kaydı', 'Quote' => 'Söz', 'Redirect' => 'Yönlendirme',
        'Setting' => 'Ayar', 'Subscriber' => 'Abone', 'Tag' => 'Etiket', 'TimelineEntry' => 'Zaman tüneli', 'User' => 'Kullanıcı',
    ];

    public static function typeLabel(?string $type): string
    {
        $base = class_basename((string) $type);

        return self::TYPE_LABELS[$base] ?? $base;
    }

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
            TextEntry::make('subject_type')->label('İçerik')->formatStateUsing(fn ($state) => static::typeLabel($state)),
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
                TextColumn::make('causer.name')->visibleFrom('md')->label('Kullanıcı')->placeholder('Sistem'),
                TextColumn::make('event')->label('İşlem')->badge()->formatStateUsing(fn ($state) => ['created' => 'Oluşturdu', 'updated' => 'Güncelledi', 'deleted' => 'Sildi'][$state] ?? $state)
                    ->color(fn ($state) => ['created' => 'success', 'updated' => 'info', 'deleted' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('subject_type')->label('İçerik türü')->formatStateUsing(fn ($state) => static::typeLabel($state)),
                TextColumn::make('subject_id')->visibleFrom('md')->label('No'),
            ])
            ->filters([SelectFilter::make('event')->label('İşlem')->options(['created' => 'Oluşturma', 'updated' => 'Güncelleme', 'deleted' => 'Silme'])])
            ->recordActions([ViewAction::make(), DeleteAction::make()])
            // seçilen kayıtlar toplu silinir (satır başındaki kutular / başlıktaki "tümünü seç")
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivities::route('/')];
    }
}
