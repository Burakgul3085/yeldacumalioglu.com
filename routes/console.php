<?php

use App\Http\Controllers\SitemapController;
use App\Support\MailSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler (sunucuda tek cron satırı yeterli):
|   * * * * * cd /var/www/yeldacumalioglu && php8.4 artisan schedule:run >> /dev/null 2>&1
*/

// Her gece veritabanı + arşiv dosyaları yedeği; eski yedekler temizlenir, sağlık kontrol edilir.
Schedule::command('backup:clean')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('09:00');

// Site haritası önbelleği gece yenilenir.
Schedule::call(fn () => SitemapController::forget())->dailyAt('04:00')->name('sitemap-refresh');

// Süresi dolmuş önbellek kayıtları (veritabanı önbelleği bunları kendiliğinden silmez) her gece temizlenir.
Schedule::call(function () {
    if (config('cache.default') === 'database') {
        DB::connection(config('cache.stores.database.connection'))->table(config('cache.stores.database.table', 'cache'))
            ->where('expiration', '<=', time())->delete();
    }
})->dailyAt('04:15')->name('cache-prune');

// Ajanda: zamanı gelen hatırlatıcılar ve sabah özeti (08.00) e-postayla gönderilir.
Schedule::command('agenda:send')->everyMinute()->withoutOverlapping(10);

// Eski işlem günlüğü kayıtları (1 yıldan eski) temizlenir.
Schedule::command('activitylog:clean --days=365')->weekly();

// Acil durum: e-posta gönderilemez olursa panel girişindeki e-posta kodu sunucudan kapatılır / yeniden açılır.
//   php artisan panel:giris-kodu kapat   ·   php artisan panel:giris-kodu ac   ·   php artisan panel:giris-kodu durum
Artisan::command('panel:giris-kodu {islem=durum : ac, kapat ya da durum}', function (string $islem) {
    $islem = strtolower($islem);
    if (in_array($islem, ['ac', 'aç', 'kapat'], true)) {
        MailSettings::setLoginCodeDisabled($islem === 'kapat');
    } elseif ($islem !== 'durum') {
        $this->error('Kullanım: php artisan panel:giris-kodu ac|kapat|durum');

        return 1;
    }
    $this->line('Site e-postası: '.(MailSettings::address() ?? 'ayarlanmadı')
        .(MailSettings::isVerified() ? ' (doğrulandı)' : ' (doğrulanmadı)'));
    $this->info('Panel girişinde e-posta kodu: '.(MailSettings::loginCodeEnabled() ? 'AÇIK' : 'KAPALI'));

    return 0;
})->purpose('Panel girişindeki e-posta doğrulama kodunu aç / kapat');
