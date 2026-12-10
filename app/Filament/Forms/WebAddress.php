<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TextInput;

/**
 * Web adresi alanı: kişi "instagram.com/yelda" ya da "www.ornek.com" yazabilir; alandan çıkınca başına
 * https:// kendiliğinden eklenir (yoksa "geçerli bir URL değil" hatası çıkıyordu). Kullanım: TextInput::make('url')->webAddress()
 */
class WebAddress
{
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        // site içi adres (/kitaplar), e-posta ya da telefon bağlantısı olduğu gibi kalır
        if (preg_match('~^(https?://|/|mailto:|tel:)~i', $value)) {
            return $value;
        }

        return 'https://'.preg_replace('~^/+~', '', $value);
    }

    public static function register(): void
    {
        TextInput::macro('webAddress', function (): TextInput {
            /** @var TextInput $this */
            return $this
                // doğrulama da başına https:// eklenmiş hâline bakar: kişi alandan çıkmadan Kaydet'e bassa da hata vermez
                ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = WebAddress::normalize(is_string($value) ? $value : null);
                    if ($normalized !== null && ! str_starts_with($normalized, '/') && ! filter_var($normalized, FILTER_VALIDATE_URL)) {
                        $fail('Bu bir web adresine benzemiyor. Ör. instagram.com/kullaniciadi');
                    }
                })
                ->inputMode('url')
                ->placeholder('ornek.com')
                ->prefixIcon('heroicon-m-globe-alt')
                ->live(onBlur: true)
                ->afterStateUpdated(function (TextInput $component, ?string $state): void {
                    $normalized = WebAddress::normalize($state);
                    if ($normalized !== $state) {
                        $component->state($normalized);
                    }
                })
                ->dehydrateStateUsing(fn (?string $state) => WebAddress::normalize($state));
        });
    }
}
