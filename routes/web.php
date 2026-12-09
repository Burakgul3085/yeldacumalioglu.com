<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
| Ön yüz rotaları iki kez tanımlanır:
|  - Türkçe (varsayılan): önek yok, adlar "tr." ile başlar
|  - İngilizce: /en öneki, adlar "en." ile başlar
| Adresler (slug) iki dilde aynı kalır; yalnızca bölüm adları çevrilir.
*/
$paths = [
    'tr' => ['about' => 'portre', 'old_about' => 'hikaye', 'imprints' => 'yayinevleri', 'books' => 'kitaplar', 'writings' => 'kalemimden',
        'archive' => 'arsiv', 'collection' => 'album', 'old_collection' => 'koleksiyon', 'press' => 'basinda', 'events' => 'etkinlikler', 'people' => 'yazarlar',
        'presskit' => 'basin-kiti', 'contact' => 'iletisim', 'search' => 'ara', 'privacy' => 'kvkk', 'cookies' => 'cerez-politikasi',
        'newsletter' => 'bulten'],
    'en' => ['about' => 'portrait', 'old_about' => 'story', 'imprints' => 'imprints', 'books' => 'books', 'writings' => 'writings',
        'archive' => 'archive', 'collection' => 'album', 'old_collection' => 'collection', 'press' => 'press', 'events' => 'events', 'people' => 'authors',
        'presskit' => 'press-kit', 'contact' => 'contact', 'search' => 'search', 'privacy' => 'privacy', 'cookies' => 'cookie-policy',
        'newsletter' => 'newsletter'],
];

foreach ($paths as $locale => $p) {
    Route::middleware(SetLocale::class.':'.$locale)
        ->prefix($locale === 'tr' ? '' : $locale)
        ->name($locale.'.')
        ->group(function () use ($p, $locale) {
            Route::get('/', [SiteController::class, 'home'])->name('home');
            Route::get($p['about'], [SiteController::class, 'about'])->name('about');

            Route::get($p['imprints'], [SiteController::class, 'imprints'])->name('imprints.index');
            Route::get($p['imprints'].'/{imprint:slug}', [SiteController::class, 'imprint'])->name('imprints.show');

            // Kitaplar kataloğu kaldırıldı: kitaplar yayınevlerinin sayfasında; eski adres yayınevlerine yönlenir
            Route::get($p['books'], fn () => redirect(lroute('imprints.index'), 301));
            Route::get($p['books'].'/{book:slug}', [SiteController::class, 'book'])->name('books.show');

            Route::get($p['writings'], [SiteController::class, 'writings'])->name('writings.index');
            Route::get($p['writings'].'/{post:slug}', [SiteController::class, 'writing'])->name('writings.show');

            Route::get($p['archive'], [ArchiveController::class, 'index'])->name('archive.index');
            Route::get($p['archive'].'/'.$p['collection'].'/{collection:slug}', [ArchiveController::class, 'collection'])->name('archive.collection');
            Route::get($p['archive'].'/'.$p['old_collection'].'/{slug}', fn (string $slug) => redirect(lroute('archive.collection', $slug), 301));
            Route::get($p['archive'].'/{item:slug}', [ArchiveController::class, 'show'])->name('archive.show');

            Route::get($p['press'], [SiteController::class, 'press'])->name('press.index');
            Route::get($p['events'], [SiteController::class, 'events'])->name('events.index');
            Route::get($p['events'].'/{event:slug}', [SiteController::class, 'event'])->name('events.show');
            // Yazarlar bölümü kaldırıldı (yazarlar yayınevi sitelerinde tanıtılıyor); eski adresler yayınevlerine yönlenir
            Route::get($p['people'].'/{slug?}', fn () => redirect(lroute('imprints.index'), 301));

            // Eski "Hikâye" adresi: sayfanın adı artık Portre
            Route::permanentRedirect($p['old_about'], ($locale === 'tr' ? '/' : '/en/').$p['about']);

            // Eski "Basın kiti" adresi: kısa biyografi artık Portre'nin başında
            Route::permanentRedirect($p['presskit'], ($locale === 'tr' ? '/' : '/en/').$p['about'].'#kisaca');
            Route::get($p['search'], [SiteController::class, 'search'])->middleware('throttle:60,1')->name('search');
            Route::get($p['search'].'/oneri', [SiteController::class, 'suggest'])->middleware('throttle:120,1')->name('search.suggest');
            Route::get($p['privacy'], [SiteController::class, 'legal'])->defaults('type', 'privacy')->name('privacy');
            Route::get($p['cookies'], [SiteController::class, 'legal'])->defaults('type', 'cookies')->name('cookies');

            Route::get($p['contact'], [ContactController::class, 'show'])->name('contact');
            Route::post($p['contact'], [ContactController::class, 'send'])->middleware('throttle:contact')->name('contact.send');
            Route::post($p['newsletter'], [ContactController::class, 'subscribe'])->middleware('throttle:contact')->name('newsletter.subscribe');
            Route::get($p['newsletter'].'/onay/{token}', [ContactController::class, 'confirm'])->middleware('throttle:30,1')->name('newsletter.confirm');
            Route::get($p['newsletter'].'/ayril/{token}', [ContactController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
            Route::post($p['newsletter'].'/ayril/{token}', [ContactController::class, 'unsubscribeConfirm'])->middleware('throttle:30,1')->name('newsletter.unsubscribe.confirm');

        });
}

// Korumalı arşiv dosyaları (görünürlük kontrolü ile)
Route::get('_arsiv/dosya/{media}/{conversion?}', [ArchiveController::class, 'file'])
    ->where('conversion', 'thumb|medium|large')->name('archive.file');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Panelde oluşturulan serbest sayfalar en sonda (diğer adreslerle çakışmasın).
// Türkçe catch-all, 'en' önekini ve sistem adreslerini yakalamaz.
foreach (array_keys($paths) as $locale) {
    Route::middleware(SetLocale::class.':'.$locale)
        ->prefix($locale === 'tr' ? '' : $locale)
        ->name($locale.'.')
        ->group(fn () => Route::get('{page:slug}', [SiteController::class, 'page'])
            ->where('page', '(?!en$|yonetim|livewire|_arsiv|storage|build)[a-z0-9-]+')
            ->name('page'));
}
