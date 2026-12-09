<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Auth\LoginCodeAuthentication;
use App\Filament\Pages\Settings;
use App\Models\User;
use App\Notifications\LoginCode;
use App\Support\MailSettings;
use App\Support\TrustedDevice;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Site e-postası (Gmail) ve panel girişinde e-posta kodu:
 * - e-posta doğrulanmadan kod istenmez (kimse dışarıda kalmaz)
 * - doğrulanınca şifreden sonra koda gider; kod girilince giriş ve 30 gün hatırlama
 */
class LoginCodeTest extends TestCase
{
    use RefreshDatabase;

    private const APP_PASSWORD = 'abcdefghijklmnop';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function admin(): User
    {
        $u = User::create(['name' => 'Yelda', 'email' => 'yonetici@example.test', 'password' => 'Gizli-sifre-1', 'is_active' => true]);
        $u->assignRole('super-admin');

        return $u;
    }

    private function verifyMail(): void
    {
        MailSettings::store('site@gmail.com', 'Yelda Cumalıoğlu', self::APP_PASSWORD);
        MailSettings::markVerified();
    }

    private function login(): Testable
    {
        return Livewire::test(Login::class)
            ->fillForm(['email' => 'yonetici@example.test', 'password' => 'Gizli-sifre-1'])
            ->call('authenticate');
    }

    public function test_without_a_verified_mailer_login_needs_no_code(): void
    {
        Notification::fake();
        $this->admin();
        MailSettings::store('site@gmail.com', null, self::APP_PASSWORD); // kayıtlı ama denenmemiş

        $this->login()->assertHasNoFormErrors()->assertRedirect();
        $this->assertAuthenticated();
        Notification::assertNothingSent();
    }

    public function test_verified_mailer_requires_the_emailed_code_and_remembers_the_browser(): void
    {
        Notification::fake();
        $user = $this->admin();
        $this->verifyMail();

        $page = $this->login();
        $this->assertGuest();
        $code = null;
        Notification::assertSentTo($user, LoginCode::class, function (LoginCode $n) use (&$code) {
            $code = $n->code;

            return strlen($n->code) === 6 && $n->codeExpiryMinutes === 10;
        });

        // yanlış kod: giriş yok
        $page->set('data.multiFactor.email_code.code', $code === '000000' ? '111111' : '000000')
            ->call('authenticate');
        $this->assertGuest();

        // doğru kod: giriş + 30 günlük güvenilir cihaz çerezi
        $page->set('data.multiFactor.email_code.code', $code)
            ->call('authenticate')
            ->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $queued = collect(app('cookie')->getQueuedCookies())->firstWhere(fn ($c) => $c->getName() === TrustedDevice::COOKIE);
        $this->assertNotNull($queued);
        $this->assertEqualsWithDelta(now()->addDays(30)->getTimestamp(), $queued->getExpiresTime(), 120);
    }

    public function test_code_step_shows_where_the_code_went_and_can_go_back(): void
    {
        Notification::fake();
        $this->admin();
        $this->verifyMail();

        $page = $this->login()
            ->assertSee('kontrol</em> edin', false)
            ->assertSee('y•••••ci@example.test')
            ->assertSee('Giriş adımları')
            ->assertSee('Kodun geçerlilik süresi')
            ->assertSee('30 gün')
            ->assertSee('Farklı hesapla giriş yap')
            ->assertSee('Doğrulama kodu');

        // geri sayım, kodun gönderildiği andan hesaplanır
        $sentAt = session(LoginCodeAuthentication::SENT_AT_KEY);
        $this->assertEqualsWithDelta(time(), $sentAt, 5);
        $page->assertSee('data-expires="'.($sentAt + 600).'"', false);

        $page->call('backToCredentials')
            ->assertSee('Oturum Aç')
            ->assertDontSee('Farklı hesapla giriş yap');
        $this->assertGuest();
    }

    public function test_trusted_browser_skips_the_code_until_the_password_changes(): void
    {
        Notification::fake();
        $user = $this->admin();
        $this->verifyMail();

        TrustedDevice::remember($user);
        $value = collect(app('cookie')->getQueuedCookies())->firstWhere(fn ($c) => $c->getName() === TrustedDevice::COOKIE)->getValue();
        request()->cookies->set(TrustedDevice::COOKIE, $value);

        $this->assertFalse($user->fresh()->hasEmailAuthentication(), 'güvenilir tarayıcıda kod istenmez');

        $user->update(['password' => 'Yeni-sifre-2']);
        $this->assertTrue($user->fresh()->hasEmailAuthentication(), 'şifre değişince güven düşer');

        request()->cookies->set(TrustedDevice::COOKIE, '1|'.now()->addDay()->getTimestamp().'|sahte');
        $this->assertTrue($user->fresh()->hasEmailAuthentication(), 'sahte çerez kabul edilmez');
    }

    public function test_emergency_command_turns_the_code_off_and_on(): void
    {
        $user = $this->admin();
        $this->verifyMail();
        $this->assertTrue($user->hasEmailAuthentication());

        $this->artisan('panel:giris-kodu', ['islem' => 'kapat'])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasEmailAuthentication());

        $this->artisan('panel:giris-kodu', ['islem' => 'ac'])->assertSuccessful();
        $this->assertTrue($user->fresh()->hasEmailAuthentication());
    }

    public function test_settings_store_the_app_password_encrypted_and_send_a_test_mail(): void
    {
        Mail::fake();
        $this->actingAs($this->admin());

        Livewire::test(Settings::class)
            ->set('data.mailcfg.address', 'Site@Gmail.com')
            ->set('data.mailcfg.from_name', 'Yelda Cumalıoğlu')
            ->set('data.mailcfg.password', 'abcd efgh ijkl mnop')
            ->call('saveMail', true)
            ->assertSet('data.mailcfg.password', null);

        $stored = MailSettings::all();
        $this->assertSame('site@gmail.com', $stored['address']);
        $this->assertNotSame(self::APP_PASSWORD, $stored['password']);
        $this->assertSame(self::APP_PASSWORD, Crypt::decryptString($stored['password']));
        $this->assertTrue(MailSettings::isVerified());
        $this->assertTrue(MailSettings::loginCodeEnabled());

        // mailer Gmail'e ayarlandı (sunucu, port, gönderen otomatik)
        MailSettings::apply();
        $this->assertSame('gmail', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.gmail.host'));
        $this->assertSame(587, config('mail.mailers.gmail.port'));
        $this->assertSame(['address' => 'site@gmail.com', 'name' => 'Yelda Cumalıoğlu'], config('mail.from'));

        // şifre boş bırakılınca kayıtlı şifre korunur; yeni adres doğrulamayı düşürür
        Livewire::test(Settings::class)->set('data.mailcfg.address', 'baska@gmail.com')->call('saveMail');
        $this->assertSame(self::APP_PASSWORD, MailSettings::password());
    }

    public function test_invalid_app_password_is_rejected_and_editors_cannot_manage_mail(): void
    {
        $this->actingAs($this->admin());
        Livewire::test(Settings::class)
            ->set('data.mailcfg.address', 'site@gmail.com')
            ->set('data.mailcfg.password', 'normal-gmail-sifrem')
            ->call('saveMail', true);
        $this->assertNull(MailSettings::password());
        $this->assertFalse(MailSettings::loginCodeEnabled());

        $editor = User::create(['name' => 'E', 'email' => 'editor@example.test', 'password' => 'Gizli-sifre-1', 'is_active' => true]);
        $editor->assignRole('editor');
        $this->actingAs($editor);
        $this->assertFalse(Settings::canManageMail());
        Livewire::test(Settings::class)->call('saveMail', true)->assertForbidden();
    }
}
