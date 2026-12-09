<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sitenin e-posta gönderimi (Gmail). Panelde yalnızca Gmail adresi, 16 haneli uygulama şifresi
 * ve görünen ad girilir; sunucu, port ve şifreleme burada sabittir.
 *
 * Saklama (settings tablosu, "mail" anahtarı):
 *   address, from_name, password (şifreli), verified (adres+şifre parmak izi: deneme maili başarıyla
 *   gittiyse), verified_at, login_code_disabled (acil durumda sunucudan kapatma).
 */
class MailSettings
{
    public const HOST = 'smtp.gmail.com';

    public const PORT = 587;   // STARTTLS

    public const DEFAULT_NAME = 'Yelda Cumalıoğlu';

    /** Ayarlar ilk kez uygulanmadan önceki (.env) posta yapılandırması */
    protected static ?array $original = null;

    public static function all(): array
    {
        return (array) Setting::get('mail', []);
    }

    public static function address(): ?string
    {
        $a = trim((string) (static::all()['address'] ?? ''));

        return $a !== '' ? mb_strtolower($a) : null;
    }

    public static function fromName(): string
    {
        return trim((string) (static::all()['from_name'] ?? '')) ?: (string) (setting('general.site_name') ?: self::DEFAULT_NAME);
    }

    /** Uygulama şifresi (çözülmüş); yoksa ya da çözülemiyorsa null */
    public static function password(): ?string
    {
        $enc = static::all()['password'] ?? null;
        if (! $enc) {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (Throwable) {
            return null;
        }
    }

    /** Google "abcd efgh ijkl mnop" biçiminde verir: boşluklar atılır */
    public static function normalizePassword(?string $password): string
    {
        return (string) preg_replace('/\s+/', '', (string) $password);
    }

    public static function isConfigured(): bool
    {
        return static::address() !== null && static::password() !== null;
    }

    protected static function fingerprint(string $address, string $password): string
    {
        return hash_hmac('sha256', mb_strtolower($address).'|'.$password, (string) config('app.key'));
    }

    /** Şu anki adres ve şifreyle deneme maili başarıyla gönderildi mi? */
    public static function isVerified(): bool
    {
        if (! static::isConfigured()) {
            return false;
        }

        return hash_equals((string) (static::all()['verified'] ?? ''), static::fingerprint(static::address(), static::password()));
    }

    /** Panel girişinde e-posta kodu istensin mi? (mailer doğrulandıysa ve acil durumda kapatılmadıysa) */
    public static function loginCodeEnabled(): bool
    {
        return static::isVerified() && ! (static::all()['login_code_disabled'] ?? false);
    }

    /** Ayarları kaydeder; yeni şifre boşsa eskisi korunur. Adres ya da şifre değişince doğrulama düşer. */
    public static function store(?string $address, ?string $fromName, ?string $newPassword): void
    {
        $data = static::all();
        $data['address'] = $address ? mb_strtolower(trim($address)) : null;
        $data['from_name'] = $fromName ? trim($fromName) : null;
        $newPassword = static::normalizePassword($newPassword);
        if ($newPassword !== '') {
            $data['password'] = Crypt::encryptString($newPassword);
        }
        if (! $data['address']) {
            unset($data['password']);
        }
        Setting::put('mail', $data);
    }

    public static function markVerified(): void
    {
        $data = static::all();
        $data['verified'] = static::fingerprint(static::address(), static::password());
        $data['verified_at'] = now()->toIso8601String();
        Setting::put('mail', $data);
    }

    public static function setLoginCodeDisabled(bool $disabled): void
    {
        $data = static::all();
        $data['login_code_disabled'] = $disabled;
        Setting::put('mail', $data);
    }

    /**
     * Kayıtlı Gmail ayarlarını Laravel'in posta yapılandırmasına uygular. Ayar yoksa .env'deki
     * yapılandırma (yerelde "log") kullanılır. Çözülmüş posta göndericileri temizlenir ki yeni
     * şifre aynı istekte / aynı kuyruk işçisinde hemen kullanılsın.
     */
    public static function apply(): void
    {
        static::$original ??= [
            'default' => config('mail.default'),
            'from' => config('mail.from'),
            'backup_to' => config('backup.notifications.mail.to'),
            'backup_from' => config('backup.notifications.mail.from'),
        ];

        try {
            $configured = static::isConfigured();
        } catch (Throwable) {
            $configured = false;   // veritabanı hazır değil (kurulum, migrate)
        }

        if ($configured) {
            $address = static::address();
            config([
                'mail.default' => 'gmail',
                'mail.mailers.gmail' => [
                    'transport' => 'smtp',
                    'host' => self::HOST,
                    'port' => self::PORT,
                    'scheme' => 'smtp',
                    'username' => $address,
                    'password' => static::password(),
                    'timeout' => 20,
                    'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
                ],
                'mail.from' => ['address' => $address, 'name' => static::fromName()],
                'backup.notifications.mail.to' => setting('contact.notify_email') ?: $address,
                'backup.notifications.mail.from' => ['address' => $address, 'name' => static::fromName()],
            ]);
        } else {
            config([
                'mail.default' => static::$original['default'],
                'mail.from' => static::$original['from'],
                'backup.notifications.mail.to' => static::$original['backup_to'],
                'backup.notifications.mail.from' => static::$original['backup_from'],
            ]);
        }

        if (app()->resolved('mail.manager')) {
            Mail::purge('gmail');
            Mail::purge(static::$original['default']);
        }
    }

    /** Gmail'in hata yanıtını yöneticinin anlayacağı Türkçe bir cümleye çevirir */
    public static function explain(Throwable $e): string
    {
        $m = $e->getMessage();

        return match (true) {
            str_contains($m, '535') || str_contains($m, 'Username and Password not accepted') || str_contains($m, 'BadCredentials') => 'Gmail adresi ya da uygulama şifresi kabul edilmedi. 16 haneli uygulama şifresini (normal Gmail şifreniz değil) doğru girdiğinizden ve bu şifrenin aynı Gmail hesabına ait olduğundan emin olun.',
            str_contains($m, '534') || str_contains($m, 'Application-specific password required') => 'Google bu hesap için uygulama şifresi istiyor: normal şifre değil, "Uygulama şifreleri" sayfasından alınan 16 haneli şifre girilmeli.',
            str_contains($m, 'Connection could not be established') || str_contains($m, 'timed out') || str_contains($m, 'getaddrinfo') => 'Gmail sunucusuna bağlanılamadı. İnternet bağlantısını ya da sunucunun dışarıya e-posta gönderme iznini (587 numaralı bağlantı noktası) kontrol edin.',
            default => 'E-posta gönderilemedi: '.mb_substr($m, 0, 200),
        };
    }
}
