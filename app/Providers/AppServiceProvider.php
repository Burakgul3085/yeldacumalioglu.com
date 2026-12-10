<?php

namespace App\Providers;

use App\Filament\Forms\WebAddress;
use App\Http\Controllers\SitemapController;
use App\Listeners\ProcessArchiveMedia;
use App\Models\Imprint;
use App\Models\MenuItem;
use App\Support\MailSettings;
use App\Support\Seo;
use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\MediaLibrary\Conversions\Events\ConversionWillStartEvent;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        // Güvenlik: canlıda bütün bağlantılar (e-postalar, şifre sıfırlama, site haritası) yalnızca .env'deki
        // APP_URL'den üretilir; isteğin başlıklarıyla başka bir alan adına çevrilemez.
        if ($this->app->isProduction() && filled($root = config('app.url'))) {
            URL::forceRootUrl($root);
            if (str_starts_with($root, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // panelde web adresi alanları: https:// yazılmasa da kabul edilir (alandan çıkınca eklenir)
        WebAddress::register();

        // panelde tek şifre kuralı (kullanıcı ekranı + profil): en az 10 karakter, büyük/küçük harf ve rakam
        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers());

        // panel dosya yükleme alanı: cümle düzeninde Türkçe ("Dosyanızı Sürükleyin & Bırakın…" yerine)
        // ve her alanda varsayılan fotoğraf sınırı (30 MB) ile başlığın yanında sınır notu;
        // PDF / video kabul eden alanlar kendi sınırını ve notunu verir (App\Support\Uploads)
        FileUpload::configureUsing(fn (FileUpload $upload) => $upload
            ->placeholder('Dosyayı sürükleyip bırakın ya da <span class="filepond--label-action">seçin</span>')
            ->maxSize(Uploads::IMAGE_KB)
            // çok dosyalı alanlarda dosyalar aynı anda en fazla 3'er gönderilir: onlarca büyük
            // dosya sunucuyu tıkayıp yüklemeleri yarıda kesmesin
            ->maxParallelUploads(3)
            // Güvenlik: SVG içine kod gömülebilir; yalnızca SVG'yi açıkça kabul eden alan (imza) alır
            ->rule(fn (FileUpload $component) => Uploads::rejectSvgRule($component))
            ->hint(Uploads::imageHint()));

        // metin editörlerinde "dosya ekle" ile görsel eklenebilir (varsayılan 12 MB yerine 30 MB)
        RichEditor::configureUsing(fn (RichEditor $editor) => $editor
            ->fileAttachmentsMaxSize(Uploads::IMAGE_KB)
            ->fileAttachmentsAcceptedFileTypes(Uploads::IMAGE_TYPES));

        // büyük fotoğrafın (30 MB, 50+ megapiksel) küçük boyları üretilirken GD tüm görseli
        // belleğe açar; 256 MB sınırında yükleme yarıda kalıyordu
        Event::listen(ConversionWillStartEvent::class, fn () => Uploads::raiseMemoryLimit());

        // Site e-postası (Gmail) panelden ayarlanır: posta ilk kullanıldığında ve her kuyruk işinden önce
        // kayıtlı ayarlar uygulanır (şifre değişince uzun süre çalışan kuyruk işçisi de yenisini kullanır).
        $this->app->afterResolving('mail.manager', fn () => MailSettings::apply());
        Event::listen(JobProcessing::class, fn () => MailSettings::apply());

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(4)->by($request->ip()));

        Event::listen(MediaHasBeenAddedEvent::class, ProcessArchiveMedia::class);

        // site haritası içerik değişince yeniden üretilir (yeni kitap / yazı / albüm hemen görünür)
        foreach (SitemapController::MODELS as $model) {
            $model::saved(fn () => SitemapController::forget());
            $model::deleted(fn () => SitemapController::forget());
        }
        Event::listen(MediaHasBeenAddedEvent::class, fn () => SitemapController::forget());

        View::composer('layouts.site', function ($view) {
            $view->with([
                'headerMenu' => rescue(fn () => MenuItem::tree('header'), collect(), false),
                'footerMenu' => rescue(fn () => MenuItem::tree('footer'), collect(), false),
                'footerImprints' => rescue(fn () => Imprint::active()->with('media')->get(), collect(), false),
            ]);
        });
    }
}
