<?php

namespace App\Filament\Pages;

use App\Filament\Support\Nav;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/** Yedekler: listele, şimdi yedek al, indir, sil. */
class Backups extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $navigationLabel = 'Yedekler';

    protected static ?string $title = 'Yedekler';

    protected static ?int $navigationSort = 3;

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
                'date' => \Illuminate\Support\Carbon::createFromTimestamp($disk->lastModified($f))->timezone(config('app.timezone')),
            ])
            ->sortByDesc('date')->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')->label('Veritabanını şimdi yedekle')->icon('heroicon-o-play')
                ->requiresConfirmation()
                ->action(function () {
                    $code = Artisan::call('backup:run', ['--only-db' => true, '--disable-notifications' => true]);
                    $code === 0
                        ? Notification::make()->title('Yedek alındı')->success()->send()
                        : Notification::make()->title('Yedek alınamadı')->body(Artisan::output())->danger()->send();
                }),
        ];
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
