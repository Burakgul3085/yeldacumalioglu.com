<?php

namespace App\Filament\Pages;

use App\Filament\Support\Nav;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/** Yedekler: listele, şimdi yedek al, indir, sil. */
class Backups extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $navigationLabel = 'Yedekler';

    protected static ?string $title = 'Yedekler';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'yedekler';

    protected string $view = 'filament.pages.backups';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function getBackups(): array
    {
        $disk = Storage::disk('backups');

        return collect($disk->allFiles())
            ->filter(fn ($f) => str_ends_with($f, '.zip'))
            ->map(fn ($f) => [
                'path' => $f,
                'name' => basename($f),
                'size' => Number::fileSize($disk->size($f)),
                'date' => Carbon::createFromTimestamp($disk->lastModified($f))->timezone(config('app.timezone')),
            ])
            ->sortByDesc('date')->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')->label('Veritabanını şimdi yedekle')->icon('heroicon-o-play')
                ->requiresConfirmation()
                ->action(function () {
                    static::exposeSystemEnvironment();
                    $code = Artisan::call('backup:run', ['--only-db' => true, '--disable-notifications' => true]);
                    if ($code === 0) {
                        Notification::make()->title('Yedek alındı')->success()->send();

                        return;
                    }
                    // teknik çıktı günlüğe; kullanıcıya anlaşılır neden
                    $output = Artisan::output();
                    Log::error('Panelden yedek alınamadı', ['output' => $output]);
                    Notification::make()->title('Yedek alınamadı')->danger()->persistent()
                        ->body(static::failureReason($output))->send();
                }),
        ];
    }

    /**
     * Web isteğinde mysqldump'ın sistem değişkenlerini görmesini sağlar.
     *
     * Alt süreç (Symfony Process) yalnızca hem ortamda hem $_SERVER'da olan değişkenleri
     * aktarır; web isteğinde $_SERVER'da yalnızca .env değerleri bulunur. Windows'ta
     * SystemRoot eksik kalınca mysqldump ağ bağlantısı kuramaz (hata 10106).
     * Komut satırında (gece yedeği) $_SERVER zaten tüm ortamı içerir.
     */
    public static function exposeSystemEnvironment(): void
    {
        foreach (['SystemRoot', 'windir', 'SystemDrive', 'PATH', 'PATHEXT', 'COMSPEC', 'TEMP', 'TMP'] as $name) {
            $value = getenv($name);
            if ($value !== false && ! array_key_exists($name, $_SERVER)) {
                $_SERVER[$name] = $value;
            }
        }
    }

    /** Yedek hatasının Türkçe, anlaşılır açıklaması (ayrıntı laravel.log'a yazılır). */
    public static function failureReason(string $output): string
    {
        return match (true) {
            str_contains($output, 'mysqldump') && preg_match('/not recognized|not found|No such file/i', $output) === 1 => 'Veritabanı yedekleme programı (mysqldump) bulunamadı. .env dosyasında DB_DUMP_BINARY_PATH ile bulunduğu klasörü belirtin.',
            preg_match("/Can't (connect|create TCP)/i", $output) === 1 => 'Yedekleme programı veritabanı sunucusuna bağlanamadı; MySQL\'in çalıştığını kontrol edin.',
            preg_match('/Access denied/i', $output) === 1 => 'Veritabanına bağlanma izni reddedildi; .env dosyasındaki veritabanı kullanıcı bilgilerini kontrol edin.',
            preg_match('/disk|space|Permission denied/i', $output) === 1 => 'Yedek dosyası yazılamadı: diskte yer ya da klasör izni sorunu var.',
            default => 'Beklenmeyen bir hata oluştu; ayrıntı sistem günlüğüne (storage/logs/laravel.log) yazıldı.',
        };
    }

    public function download(string $path)
    {
        abort_unless(in_array($path, Storage::disk('backups')->allFiles(), true), 404);

        return Storage::disk('backups')->download($path);
    }

    public function delete(string $path): void
    {
        abort_unless(in_array($path, Storage::disk('backups')->allFiles(), true), 404);
        Storage::disk('backups')->delete($path);
        Notification::make()->title('Yedek silindi')->success()->send();
    }
}
