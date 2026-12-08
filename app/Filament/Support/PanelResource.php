<?php

namespace App\Filament\Support;

/**
 * Tüm panel kaynaklarında ortak davranış:
 *  - Başlık, menü ve iz yolunda Türkçe cümle düzeni ("Gelen mesajlar", "Türler ve etiketler");
 *    Filament varsayılanı her kelimeyi büyütüyordu ("Türler Ve Etiketler").
 *  - Erişim: içerik kaynaklarını süper yönetici ve editör görür. Daha dar ya da geniş erişim
 *    gereken kaynak kendi canAccess() yöntemini tanımlar (sınıftaki yöntem bu trait'i ezer).
 */
trait PanelResource
{
    public static function getTitleCaseModelLabel(): string
    {
        return self::sentence(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return self::sentence(static::getPluralModelLabel());
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['super-admin', 'editor']);
    }

    /** Türkçe ilk harf büyütme (i → İ, ı → I). */
    public static function sentence(string $text): string
    {
        $first = mb_substr($text, 0, 1);
        $upper = match ($first) {
            'i' => 'İ',
            'ı' => 'I',
            default => mb_strtoupper($first),
        };

        return $upper.mb_substr($text, 1);
    }
}
