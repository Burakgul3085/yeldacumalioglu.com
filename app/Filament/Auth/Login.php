<?php

namespace App\Filament\Auth;

use App\Support\TrustedDevice;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Giriş: e-posta + şifre doğruysa e-postaya kod gider (bkz. LoginCodeAuthentication).
 * Kod doğru girilip giriş tamamlanınca bu tarayıcı 30 gün hatırlanır.
 *
 * Kod ekranı: adım göstergesi ve zarf (üstte), 6 kutu (Filament), geri sayım, yeni kod
 * bekleme süresi, "30 gün hatırlanır" notu ve "farklı hesapla giriş" (altta).
 */
class Login extends BaseLogin
{
    /** Yeni kod istemeden önce beklenen süre (Filament dakikada en çok 2 gönderime izin verir) */
    public const RESEND_AFTER_SECONDS = 30;

    public function authenticate(): ?LoginResponse
    {
        $withCode = $this->isSubmittingMultiFactorChallenge();

        $response = parent::authenticate();

        if ($response && $withCode && ($user = Filament::auth()->user())) {
            TrustedDevice::remember($user);
        }

        return $response;
    }

    public function isOnCodeStep(): bool
    {
        return filled($this->userUndertakingMultiFactorAuthentication);
    }

    public function getHeading(): string|Htmlable|null
    {
        return $this->isOnCodeStep()
            ? new HtmlString('E-postanızı <em>kontrol</em> edin')
            : parent::getHeading();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->isOnCodeStep() ? null : parent::getSubheading();
    }

    /** Filament ile aynı sıra; kod formunun önüne üst bölüm, arkasına alt bölüm eklenir */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
            $this->getFormContentComponent(),
            View::make('filament.auth.code-intro')->visible(fn () => $this->isOnCodeStep())
                ->viewData(fn () => ['email' => $this->maskedEmail()]),
            $this->getMultiFactorChallengeFormContentComponent(),
            View::make('filament.auth.code-outro')->visible(fn () => $this->isOnCodeStep())
                ->viewData(fn () => $this->codeTimes()),
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER),
        ]);
    }

    /** Kodun gittiği adres, gizlenmiş: b•••••85@gmail.com */
    public function maskedEmail(): ?string
    {
        $email = (string) ($this->getUserUndertakingMultiFactorAuthentication()?->email ?? '');
        if (! str_contains($email, '@')) {
            return null;
        }
        [$name, $domain] = explode('@', $email, 2);
        $len = mb_strlen($name);
        $shown = $len <= 3 ? mb_substr($name, 0, 1) : mb_substr($name, 0, 1).str_repeat('•', max(3, $len - 3)).mb_substr($name, -2);

        return ($len <= 3 ? $shown.'•••' : $shown).'@'.$domain;
    }

    /** @return array{expiresAt: int, resendAt: int} saniye cinsinden zaman damgaları (tarayıcıda geri sayılır) */
    public function codeTimes(): array
    {
        $sentAt = (int) session(LoginCodeAuthentication::SENT_AT_KEY, time());

        return [
            'expiresAt' => $sentAt + LoginCodeAuthentication::EXPIRY_MINUTES * 60,
            'resendAt' => $sentAt + self::RESEND_AFTER_SECONDS,
        ];
    }

    /** "Farklı hesapla giriş yap": kod adımından e-posta / şifre adımına döner */
    public function backToCredentials(): void
    {
        $this->userUndertakingMultiFactorAuthentication = null;
        $this->form->fill();
    }
}
