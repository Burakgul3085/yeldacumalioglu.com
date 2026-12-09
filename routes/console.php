<?php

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
Schedule::call(fn () => cache()->forget('sitemap.xml'))->dailyAt('04:00')->name('sitemap-refresh');

// Süresi dolmuş önbellek kayıtları (veritabanı önbelleği bunları kendiliğinden silmez) her gece temizlenir.
Schedule::call(function () {
    if (config('cache.default') === 'database') {
        DB::connection(config('cache.stores.database.connection'))->table(config('cache.stores.database.table', 'cache'))
            ->where('expiration', '<=', time())->delete();
    }
})->dailyAt('04:15')->name('cache-prune');

// Eski işlem günlüğü kayıtları (1 yıldan eski) temizlenir.
Schedule::command('activitylog:clean --days=365')->weekly();
