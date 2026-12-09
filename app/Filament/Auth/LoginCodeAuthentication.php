<?php

namespace App\Filament\Auth;

use App\Notifications\LoginCode;
use App\Support\MailSettings;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Notifications\Notification;
use Throwable;

/**
 * Girişte e-postaya giden 6 haneli kod (Filament'in e-posta doğrulaması üzerine).
 * - Kullanıcı profilinde açıp kapatma yok: site e-postası ayarlanınca herkes için açıktır.
 * - Kod gönderilemezse giriş ekranında nedeni söylenir (sessizce beklemek yok).
 */
class LoginCodeAuthentication extends EmailAuthentication
{
    public const EXPIRY_MINUTES = 10;

    public const SENT_AT_KEY = 'yc_login_code_sent_at';

    public static function make(): static
    {
        return parent::make()
            ->codeExpiryMinutes(self::EXPIRY_MINUTES)
            ->codeNotification(LoginCode::class);
    }

    public function getManagementSchemaComponents(): array
    {
        return [];
    }

    public function getActions(): array
    {
        return [];
    }

    public function sendCode(HasEmailAuthentication $user): bool
    {
        MailSettings::apply();
        try {
            $sent = parent::sendCode($user);
            if ($sent) {
                // kod ekranındaki geri sayım ve "yeni kod" bekleme süresi buna göre hesaplanır
                session()->put(self::SENT_AT_KEY, time());
            }

            return $sent;
        } catch (Throwable $e) {
            report($e);
            Notification::make()->danger()->persistent()
                ->title('Doğrulama kodu e-postayla gönderilemedi')
                ->body(MailSettings::explain($e).' Sorun sürerse sitenizi yöneten kişiye haber verin.')
                ->send();

            return false;
        }
    }
}
