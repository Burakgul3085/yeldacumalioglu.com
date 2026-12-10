<?php

namespace Tests\Feature;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Post;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** sitemap.xml ve robots.txt: ziyaretçinin görebildiği her sayfa haritada, gizli hiçbir şey yok. */
class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('archive');
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
    }

    /** @return array<int, string> haritadaki adresler (site köküne göre) */
    protected function locs(): array
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent());
        $this->assertNotFalse($xml, 'site haritası geçerli XML değil');

        $locs = [];
        foreach ($xml->url as $u) {
            $locs[] = '/'.ltrim(substr((string) $u->loc, strlen(url('/'))), '/');
        }

        return $locs;
    }

    public function test_no_static_robots_file_hides_the_real_rules(): void
    {
        // public/robots.txt olursa nginx onu verir: panel ayarı ve Sitemap satırı hiç çalışmaz
        $this->assertFileDoesNotExist(public_path('robots.txt'));
        $this->assertFileDoesNotExist(public_path('sitemap.xml'));
    }

    public function test_robots_in_production_points_to_the_sitemap_and_hides_private_areas(): void
    {
        $this->app['env'] = 'production';
        $body = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

        foreach (['Disallow: /yonetim', 'Disallow: /livewire', 'Disallow: /_arsiv/', 'Disallow: /ara$', 'Disallow: /en/search', 'Disallow: /bulten/', 'Sitemap: '.url('/sitemap.xml')] as $line) {
            $this->assertStringContainsString($line, $body);
        }
        $this->assertDoesNotMatchRegularExpression('/^Disallow: \/$/m', $body);

        // panelde "dizine eklensin" kapalıysa tüm site kapalı
        Setting::put('seo', ['indexable' => false] + (array) Setting::get('seo', []));
        $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
    }

    public function test_robots_outside_production_blocks_everything(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("User-agent: *\nDisallow: /\n", false);
    }

    public function test_every_public_page_is_listed_in_both_languages_with_alternates(): void
    {
        $post = Post::create(['title' => ['tr' => 'Yayında yazı'], 'slug' => 'yayinda-yazi', 'is_published' => true, 'published_at' => now()->subDay()]);
        Post::create(['title' => ['tr' => 'Taslak'], 'slug' => 'taslak-yazi', 'is_published' => false]);
        Post::create(['title' => ['tr' => 'İleri tarihli'], 'slug' => 'ileri-tarihli', 'is_published' => true, 'published_at' => now()->addWeek()]);
        $open = ArchiveCollection::create(['title' => ['tr' => 'Açık'], 'slug' => 'acik-album', 'visibility' => 'public']);
        $hidden = ArchiveCollection::create(['title' => ['tr' => 'Özel'], 'slug' => 'ozel-album', 'visibility' => 'private']);
        $link = ArchiveCollection::create(['title' => ['tr' => 'Paylaşılan'], 'slug' => 'paylasilan-album', 'visibility' => 'unlisted']);
        $a = ArchiveItem::create(['title' => ['tr' => 'Herkese'], 'slug' => 'herkese-acik']);
        $b = ArchiveItem::create(['title' => ['tr' => 'Gizli'], 'slug' => 'gizli-albumde']);
        $c = ArchiveItem::create(['title' => ['tr' => 'Bağlantı'], 'slug' => 'baglantili']);
        $open->items()->attach($a->id, ['sort' => 1]);
        $hidden->items()->attach($b->id, ['sort' => 1]);
        $link->items()->attach($c->id, ['sort' => 1]);

        $locs = $this->locs();

        foreach (['/', '/portre', '/yayinevleri', '/kalemimden', '/arsiv', '/basinda', '/etkinlikler', '/iletisim', '/kvkk', '/cerez-politikasi',
            '/kalemimden/yayinda-yazi', '/arsiv/album/acik-album', '/arsiv/herkese-acik',
            '/en', '/en/portrait', '/en/writings/yayinda-yazi', '/en/archive/herkese-acik', '/en/privacy'] as $must) {
            $this->assertContains($must, $locs, "haritada yok: {$must}");
        }
        foreach (['taslak-yazi', 'ileri-tarihli', 'ozel-album', 'paylasilan-album', 'gizli-albumde', 'baglantili', '/yonetim', '/ara', '/sayfa/ana-sayfa'] as $never) {
            $this->assertEmpty(array_filter($locs, fn ($l) => str_contains($l, $never)), "haritada olmamalı: {$never}");
        }
        $this->assertSame(count($locs), count(array_unique($locs)), 'aynı adres iki kez var');

        // her adresin TR / EN / x-default karşılıkları
        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="en" href="'.url('/en/writings/yayinda-yazi').'"/>', $xml);
        $this->assertStringContainsString('<xhtml:link rel="alternate" hreflang="x-default" href="'.url('/kalemimden/yayinda-yazi').'"/>', $xml);
        $this->assertStringContainsString('<lastmod>'.$post->updated_at->toAtomString().'</lastmod>', $xml);

        // haritadaki her adres ziyaretçiye gerçekten açılıyor (404 / yönlendirme yok)
        foreach ($locs as $loc) {
            $this->get($loc)->assertOk();
        }
    }

    public function test_english_is_left_out_when_disabled(): void
    {
        Setting::put('general', ['en_enabled' => false] + (array) Setting::get('general', []));
        $locs = $this->locs();

        $this->assertContains('/', $locs);
        $this->assertEmpty(array_filter($locs, fn ($l) => $l === '/en' || str_starts_with($l, '/en/')));
        $this->assertStringNotContainsString('hreflang', $this->get('/sitemap.xml')->getContent());
    }

    public function test_new_content_appears_without_waiting_for_the_cache(): void
    {
        $this->assertNotContains('/kalemimden/yeni-yazi', $this->locs());

        Post::create(['title' => ['tr' => 'Yeni yazı'], 'slug' => 'yeni-yazi', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $this->assertContains('/kalemimden/yeni-yazi', $this->locs());

        Post::where('slug', 'yeni-yazi')->first()->delete();
        $this->assertNotContains('/kalemimden/yeni-yazi', $this->locs());
    }
}
