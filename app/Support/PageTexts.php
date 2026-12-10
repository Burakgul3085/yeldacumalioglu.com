<?php

namespace App\Support;

use App\Models\Imprint;

/**
 * Bölüm sayfalarının büyük başlığı ve giriş cümlesi.
 *
 * Varsayılan metinler dil dosyalarındadır (lang/{tr,en}/site.php); panelde "… sayfası" ekranından
 * yazılan metin onların yerine geçer (settings: pages.{bölüm}.{alan}.{dil}). Bir dil boş bırakılırsa
 * o dilin varsayılanı görünür: Türkçe metin İngilizce sayfaya düşmez.
 */
final class PageTexts
{
    /** bölüm => alan => dil dosyasındaki varsayılanın anahtarı */
    public const SECTIONS = [
        'imprints' => ['title' => 'site.imprints_page.title', 'lede' => 'site.imprints_page.lede'],
        'writings' => ['title' => 'site.writings_page.title', 'lede' => 'site.writings_page.lede'],
        'archive' => ['title' => 'site.archive_page.title', 'lede' => 'site.archive_page.lede'],
        'press' => ['title' => 'site.press_page.title', 'lede' => 'site.press_page.lede'],
        'events' => ['title' => 'site.evx_title', 'lede' => 'site.evx_lede'],
    ];

    /** Sitede gösterilecek metin: paneldeki ya da varsayılan. :count gibi yer tutucular doldurulur. */
    public static function get(string $section, string $field, array $replace = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $custom = setting("pages.{$section}.{$field}.{$locale}");
        $text = filled($custom) ? (string) $custom : self::default($section, $field, $locale);

        return self::fill($text, $replace);
    }

    /**
     * Varsayılan metindeki yer tutucuların bugünkü değerleri (panelde metin bu değerlerle gösterilir;
     * kişi ":count" gibi bir işaret görmez). Sitedeki değerle aynı olmalı.
     *
     * @return array<string, string>
     */
    public static function replacements(string $section): array
    {
        return match ($section) {
            'imprints' => ['count' => (string) Imprint::active()->count()],
            default => [],
        };
    }

    /** Varsayılan metin, yer tutucuları bugünkü değerleriyle doldurulmuş (panelde gösterilen hâli). */
    public static function filledDefault(string $section, string $field, string $locale): string
    {
        return self::fill(self::default($section, $field, $locale), self::replacements($section));
    }

    /** @param array<string, string> $replace */
    public static function fill(string $text, array $replace): string
    {
        foreach ($replace as $key => $value) {
            $text = str_replace(':'.$key, (string) $value, $text);
        }

        return $text;
    }

    /** Dil dosyasındaki varsayılan (yer tutucular olduğu gibi). */
    public static function default(string $section, string $field, string $locale): string
    {
        return (string) __(self::SECTIONS[$section][$field], [], $locale);
    }
}
