# yeldacumalioglu.com

Yelda Cumalıoğlu'nun kişisel sitesi ve dijital arşivi: hikâye, yayınevleri, kitaplar, yazılar, basın, etkinlikler ve arşiv.
Sitedeki her içerik (metinler, menüler, ana sayfa blokları, görseller, ayarlar) yönetim panelinden düzenlenir.

- **Altyapı:** Laravel 13, Filament 5 (yönetim paneli `/yonetim`), MySQL 8, PHP 8.4+
- **Diller:** Türkçe (varsayılan, öneksiz) ve İngilizce (`/en`)
- **Tasarım:** "Ex Libris" — Cormorant Garamond + Inter, gündüz (kâğıt) ve gece temaları

## Yerel geliştirme

```bash
cp .env.example .env          # DB_* ve ADMIN_* alanlarını doldurun
composer install
npm install
php artisan key:generate
php artisan migrate --seed    # roller, ilk yönetici ve başlangıç içeriği
php artisan storage:link
npm run build                 # ya da geliştirirken: npm run dev
php artisan serve
```

Testler ayrı bir MySQL veritabanında çalışır (`yeldacumalioglu_test`, bkz. `phpunit.xml`):

```bash
php artisan test
```

## Yayın akışı (GitHub → sunucu)

Her değişiklik önce GitHub'a gönderilir, sonra sunucu GitHub'dan günceller. Sunucuda elle dosya düzenlenmez.

1. Yerelde değişiklik → `php artisan test`
2. `git commit` → `git push origin main`
3. Sunucuda:

   ```bash
   ssh deploy@SUNUCU_IP
   bash /var/www/yeldacumalioglu/deploy/deploy.sh
   ```

`deploy.sh` siteyi kısa bir bakım moduna alır, `main` dalını çeker, bağımlılıkları kurar, ön yüzü derler,
veritabanı geçişlerini çalıştırır, önbellekleri yeniler ve PHP-FPM'i yeniden yükler.

## Sunucu (Hostinger KVM 2, Ubuntu 24.04) — ilk kurulum

```bash
REPO=git@github.com:KULLANICI/yeldacumalioglu.com.git DOMAIN=yeldacumalioglu.com bash deploy/server-setup.sh
```

Betik: Nginx, PHP 8.4-FPM, MySQL, Node 22, Composer, Supervisor (kuyruk işçisi), cron (zamanlayıcı),
güvenlik duvarı ve Let's Encrypt SSL kurar. Yapılandırma dosyaları `deploy/` klasöründedir.

## Yedekler

Her gece 03:00'te veritabanı, arşiv dosyaları ve yüklenen görseller `storage/app/backups` altına yedeklenir
(`routes/console.php`). Panelde **Sistem → Yedekler** sayfasından anlık yedek alınıp indirilebilir.
Yedekleri ayrıca sunucu dışına (ör. Hostinger anlık görüntüleri veya harici depolama) almanız önerilir.

## Klasörler

| Yol | İçerik |
| --- | --- |
| `app/Filament` | Yönetim paneli kaynakları, sayfa oluşturucu blokları, ayarlar |
| `app/Http/Controllers` | Ön yüz sayfaları, arşiv, iletişim, site haritası |
| `resources/views/blocks` | Sayfa oluşturucu bloklarının görünümleri |
| `resources/css/app.css` | Tasarım sistemi |
| `storage/app/archive` | Arşiv dosyaları (herkese açık değil; görünürlük kontrolüyle sunulur) |
| `docs/` | Araştırma, kurgu ve onaylı tasarım taslağı |
