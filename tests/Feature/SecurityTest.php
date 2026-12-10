<?php

namespace Tests\Feature;

use App\Http\Controllers\ArchiveController;
use App\Models\Post;
use App\Models\Setting;
use App\Providers\AppServiceProvider;
use App\Support\Uploads;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Forms\Components\FileUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Güvenlik denetiminde kapatılan açıkların açık kalmadığını kanıtlar.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const ATTACK = '<p>Merhaba <strong>dünya</strong></p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">tıkla</a><a href="https://ornek.com">bağlantı</a>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
    }

    private function assertClean(string $html): void
    {
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('onerror=', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        // biçim ve güvenli bağlantılar korunur
        $this->assertStringContainsString('<strong>dünya</strong>', $html);
        $this->assertStringContainsString('href="https://ornek.com"', $html);
    }

    public function test_forged_proxy_headers_cannot_change_site_links(): void
    {
        $html = $this->withHeaders([
            'X-Forwarded-Host' => 'saldirgan.example',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For' => '203.0.113.9',
        ])->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('saldirgan.example', $html);
        $this->assertSame('127.0.0.1', request()->ip());
    }

    public function test_rich_text_is_sanitized_on_the_site(): void
    {
        Post::create(['title' => ['tr' => 'Deneme'], 'slug' => 'deneme', 'body' => ['tr' => self::ATTACK], 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->assertClean($this->get('/kalemimden/deneme')->assertOk()->getContent());
    }

    public function test_custom_legal_text_is_sanitized(): void
    {
        Setting::put('legal', ['privacy' => ['tr' => '<h2>Başlık</h2>'.self::ATTACK]] + (array) Setting::get('legal', []));

        $this->assertClean($this->get(lroute('privacy'))->assertOk()->getContent());
    }

    public function test_safe_html_keeps_editor_formatting(): void
    {
        $html = '<h2>Başlık</h2><p><em>italik</em> <a href="/kitaplar" target="_blank" rel="noopener">iç</a></p><ul><li>bir</li></ul><blockquote>alıntı</blockquote><img src="/storage/a.jpg" alt="g">';
        $out = (string) safe_html($html);

        foreach (['<h2>Başlık</h2>', '<em>italik</em>', 'href="/kitaplar"', '<li>bir</li>', '<blockquote>alıntı</blockquote>', 'src="/storage/a.jpg"'] as $part) {
            $this->assertStringContainsString($part, $out);
        }
        $this->assertSame('', (string) safe_html(null));
    }

    public function test_svg_uploads_are_rejected_unless_the_field_allows_them(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $png = UploadedFile::fake()->image('foto.png', 10, 10);
        $check = fn (FileUpload $c, UploadedFile $f) => Validator::make(['f' => $f], ['f' => [Uploads::rejectSvgRule($c)]]);

        $plain = FileUpload::make('foto')->image();
        $failed = $check($plain, $svg);
        $this->assertTrue($failed->fails());
        $this->assertSame(Uploads::SVG_MESSAGE, $failed->errors()->first());
        $this->assertTrue($check($plain, $png)->passes());

        // imza alanı SVG'yi açıkça kabul eder
        $this->assertTrue($check(FileUpload::make('imza')->acceptedFileTypes(['image/png', 'image/svg+xml']), $svg)->passes());

        // kural panelin her yükleme alanına otomatik eklenir
        $this->assertNotEmpty(array_filter(FileUpload::make('x')->getValidationRules(), fn ($r) => $r instanceof \Closure));
    }

    public function test_archive_files_that_can_hold_scripts_are_sandboxed(): void
    {
        $this->assertStringContainsString('sandbox', ArchiveController::fileSecurityHeaders('image/svg+xml')['Content-Security-Policy']);
        $this->assertStringContainsString('sandbox', ArchiveController::fileSecurityHeaders('text/html')['Content-Security-Policy']);
        foreach (['image/jpeg', 'application/pdf', 'video/mp4', 'audio/mpeg'] as $mime) {
            $this->assertArrayNotHasKey('Content-Security-Policy', ArchiveController::fileSecurityHeaders($mime));
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self'");
    }

    public function test_production_links_always_use_app_url(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://yeldacumalioglu.com']);
        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('https://yeldacumalioglu.com/kvkk', url('/kvkk'));
    }
}
