<?php

namespace Tests\Feature;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Setting;
use App\Services\ArchiveImporter;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Canlıda donma/yavaşlama önlemleri: sorgu sayısı sınırlı kalmalı, önbellek değişikliği hemen görmeli,
 * arşiv dosyaları önbelleklenebilir ve (sunucu destekliyorsa) nginx'e devredilebilir olmalı.
 */
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_read_once_per_request_and_refresh_after_saving(): void
    {
        Setting::put('site', ['name' => 'Eski']);
        $this->assertSame('Eski', setting('site.name'));

        DB::enableQueryLog();
        foreach (range(1, 20) as $_) {
            setting('site.name');
        }
        $this->assertCount(0, DB::getQueryLog(), 'ayarlar istek içinde tekrar okunmamalı');

        // aynı istekte kaydedilen değer hemen görünür
        Setting::put('site', ['name' => 'Yeni']);
        $this->assertSame('Yeni', setting('site.name'));
        Setting::query()->where('key', 'site')->first()->update(['value' => ['name' => 'Model']]);
        $this->assertSame('Model', setting('site.name'));
    }

    public function test_public_pages_stay_within_a_small_query_budget(): void
    {
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
        $this->get('/')->assertOk(); // görünümler derlensin

        foreach (['/' => 45, '/portre' => 30, '/arsiv' => 30, '/iletisim' => 25, '/etkinlikler' => 30] as $url => $max) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();
            $this->assertLessThanOrEqual($max, $count, "$url sayfası $count sorgu yaptı");
        }
    }

    public function test_archive_files_support_not_modified_and_server_handoff(): void
    {
        Storage::fake('archive');
        Storage::fake('local');
        $album = ArchiveCollection::create(['title' => ['tr' => 'Deneme'], 'slug' => 'deneme', 'visibility' => 'public']);
        Storage::disk('local')->put('bulk-upload/a.png', UploadedFile::fake()->image('a.png', 40, 30)->getContent());
        app(ArchiveImporter::class)->importUploaded(['bulk-upload/a.png'], $album, ['bulk-upload/a.png' => 'Foto.png']);
        $item = ArchiveItem::firstOrFail();
        $item->update(['visibility' => 'public']);
        $media = $item->getFirstMedia('files');
        $url = '/_arsiv/dosya/'.$media->uuid;

        $first = $this->get($url)->assertOk();
        $this->assertNotNull($lm = $first->headers->get('Last-Modified'));
        $this->assertStringContainsString('public', $first->headers->get('Cache-Control'));

        // tarayıcıda zaten varsa gövdesiz 304
        $this->get($url, ['If-Modified-Since' => $lm])->assertStatus(304);

        // nginx YC_ACCEL_ROOT bildirince dosyayı PHP değil nginx gönderir; tür ve önbellek başlıkları korunur
        $root = dirname($media->getPath(), 2).'/';
        $res = $this->withServerVariables(['YC_ACCEL_ROOT' => $root])->get($url)->assertOk();
        $this->assertSame('/_korumali/'.$media->id.'/'.$media->file_name, $res->headers->get('X-Accel-Redirect'));
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('public', $res->headers->get('Cache-Control'));

        // gizli kayıt: izin yoksa nginx'e hiç devredilmez
        $item->update(['visibility' => 'private']);
        $this->withServerVariables(['YC_ACCEL_ROOT' => $root])->get($url)->assertNotFound();
    }
}
