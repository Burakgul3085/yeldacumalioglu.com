<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cookie;

/**
 * Giriş kodu girilen tarayıcı 30 gün "güvenilir" sayılır; bu sürede o tarayıcıda yalnızca e-posta
 * ve şifre yeterlidir. Çerez kullanıcıya, şifresine ve uygulama anahtarına bağlıdır: şifre
 * değişince ya da başka hesapla girilince geçersizdir. (Çerez ayrıca Laravel tarafından şifrelenir.)
 */
class TrustedDevice
{
    public const COOKIE = 'yc_guvenilir_cihaz';

    public const DAYS = 30;

    protected static function signature(Authenticatable $user, int $expires): string
    {
        return hash_hmac('sha256', $user->getAuthIdentifier().'|'.$expires.'|'.$user->getAuthPassword(), (string) config('app.key'));
    }

    public static function remember(Authenticatable $user): void
    {
        $expires = now()->addDays(self::DAYS)->getTimestamp();
        $value = $user->getAuthIdentifier().'|'.$expires.'|'.static::signature($user, $expires);

        Cookie::queue(Cookie::make(self::COOKIE, $value, self::DAYS * 24 * 60, '/', null, null, true, false, 'lax'));
    }

    public static function isTrusted(Authenticatable $user): bool
    {
        $raw = (string) request()?->cookie(self::COOKIE);
        $parts = explode('|', $raw);
        if (count($parts) !== 3) {
            return false;
        }
        [$id, $expires, $sig] = $parts;
        if ((string) $id !== (string) $user->getAuthIdentifier() || ! ctype_digit($expires) || (int) $expires < time()) {
            return false;
        }

        return hash_equals(static::signature($user, (int) $expires), $sig);
    }
}
