<?php

namespace App\Providers;

use App\Listeners\ProcessArchiveMedia;
use App\Models\Imprint;
use App\Models\MenuItem;
use App\Support\Seo;
use Filament\Forms\Components\FileUpload;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        // panelde tek şifre kuralı (kullanıcı ekranı + profil): en az 10 karakter, büyük/küçük harf ve rakam
        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers());

        // panel dosya yükleme alanı: cümle düzeninde Türkçe ("Dosyanızı Sürükleyin & Bırakın…" yerine)
        FileUpload::configureUsing(fn (FileUpload $upload) => $upload->placeholder(
            'Dosyayı sürükleyip bırakın ya da <span class="filepond--label-action">seçin</span>'
        ));

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(4)->by($request->ip()));

        Event::listen(MediaHasBeenAddedEvent::class, ProcessArchiveMedia::class);

        View::composer('layouts.site', function ($view) {
            $view->with([
                'headerMenu' => rescue(fn () => MenuItem::tree('header'), collect(), false),
                'footerMenu' => rescue(fn () => MenuItem::tree('footer'), collect(), false),
                'footerImprints' => rescue(fn () => Imprint::active()->with('media')->get(), collect(), false),
            ]);
        });
    }
}
