<?php

namespace App\Filament\Auth;

use App\Support\TrustedDevice;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;

/**
 * Giriş: e-posta + şifre doğruysa e-postaya kod gider (bkz. LoginCodeAuthentication).
 * Kod doğru girilip giriş tamamlanınca bu tarayıcı 30 gün hatırlanır.
 */
class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $withCode = $this->isSubmittingMultiFactorChallenge();

        $response = parent::authenticate();

        if ($response && $withCode && ($user = Filament::auth()->user())) {
            TrustedDevice::remember($user);
        }

        return $response;
    }
}
