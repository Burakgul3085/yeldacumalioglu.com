<?php

namespace App\Filament\Resources\Activities;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Spatie\Activitylog\Models\Activity;

class ManageActivities extends ManageRecords
{
    protected static string $resource = ActivityResource::class;

    /** "Eski kayıtları temizle" seçenekleri: gün => etiket (0 = tümü) */
    public const PRUNE_OPTIONS = [30 => '30 günden eski', 90 => '3 aydan eski', 180 => '6 aydan eski', 365 => '1 yıldan eski', 0 => 'Tüm kayıtlar'];

    protected function getHeaderActions(): array
    {
        // günlüğe elle kayıt eklenmez; eski kayıtlar tek seferde temizlenebilir
        return [
            Action::make('prune')
                ->label('Eski kayıtları temizle')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->modalHeading('İşlem günlüğünü temizle')
                ->modalDescription('Seçilen süreden eski kayıtlar kalıcı olarak silinir. Sitedeki içerik etkilenmez; yalnızca kimin ne zaman ne yaptığı bilgisi silinir.')
                ->modalSubmitActionLabel('Sil')
                ->schema([
                    Select::make('days')->label('Silinecek kayıtlar')->options(self::PRUNE_OPTIONS)->default(90)->required()->native(false),
                ])
                ->action(function (array $data) {
                    $count = static::prune((int) $data['days']);
                    $note = Notification::make()->title($count ? "{$count} kayıt silindi" : 'Silinecek kayıt yok');
                    ($count ? $note->success() : $note->info())->send();
                }),
        ];
    }

    /** $days günden eski kayıtları siler (0: hepsi); silinen kayıt sayısını döner. */
    public static function prune(int $days): int
    {
        return Activity::query()
            ->when($days > 0, fn ($q) => $q->where('created_at', '<', now()->subDays($days)))
            ->delete();
    }
}
