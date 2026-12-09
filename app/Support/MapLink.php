<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Panelde yapıştırılan Google Haritalar bağlantısını gömülebilir haritaya çevirir.
 *
 * Kabul edilenler:
 *  - Paylaş → "Bağlantıyı kopyala" kısa bağlantısı (maps.app.goo.gl/…, goo.gl/maps/…) — sunucuda bir kez çözülür, saklanır
 *  - Tarayıcı adres çubuğundaki uzun bağlantı (…/maps/place/Ad/@41.0,28.9,17z/…)
 *  - Paylaş → "Harita yerleştir" kodu (<iframe src="…/maps/embed?pb=…">) ya da yalnızca src adresi
 *  - Düz adres / koordinat metni ("Nişantaşı, İstanbul" ya da "41.04, 28.99")
 * API anahtarı gerektirmez.
 */
class MapLink
{
    /** iframe için adres; çözülemezse null */
    public static function embed(?string $input, ?string $fallback = null, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $target = static::target($input) ?? (filled($fallback) ? ['q' => static::clean($fallback)] : null);
        if (! $target) {
            return null;
        }
        if (isset($target['src'])) {
            return $target['src'];
        }

        $params = ['q' => $target['q'], 'hl' => $locale, 'z' => $target['z'] ?? 16, 'output' => 'embed'];
        if (isset($target['ll'])) {
            $params['ll'] = $target['ll'];
        }

        return 'https://maps.google.com/maps?'.http_build_query($params);
    }

    /** "Yol tarifi / Haritada aç" düğmesinin gideceği adres */
    public static function open(?string $input, ?string $fallback = null): ?string
    {
        $input = trim((string) $input);
        $target = static::target($input);

        // geçerli bir Google Haritalar bağlantısı yapıştırıldıysa ziyaretçi doğrudan oraya gider
        if ($target && ! isset($target['src']) && Str::startsWith($input, ['http://', 'https://'])) {
            return $input;
        }
        // yerleştirme kodu: içindeki koordinattan (!2d boylam !3d enlem) arama bağlantısı
        if (isset($target['src']) && preg_match('/!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/', $target['src'], $m)) {
            $target = ['q' => "{$m[2]},{$m[1]}"];
        }
        if (! isset($target['q'])) {
            $target = filled($fallback) ? ['q' => static::clean($fallback)] : null;
        }
        if (! $target) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($target['ll'] ?? $target['q']);
    }

    /** Bağlantıdaki yer adı ("Destek Publishing"); koordinat ya da yerleştirme kodunda null */
    public static function label(?string $input): ?string
    {
        $q = static::target($input)['q'] ?? null;

        return $q && ! preg_match('/^-?\d+\.\d+\s*,\s*-?\d+\.\d+$/', $q) ? $q : null;
    }

    /**
     * @return array{src?: string, q?: string, ll?: string, z?: int}|null
     */
    public static function target(?string $input): ?array
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }

        // yerleştirme kodu → src
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $input, $m)) {
            $input = html_entity_decode($m[1]);
        }

        if (! Str::startsWith($input, ['http://', 'https://'])) {
            // düz metin: koordinat ya da adres
            if (preg_match('/^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/', $input, $m)) {
                return ['q' => "{$m[1]},{$m[2]}"];
            }

            return ['q' => static::clean($input)];
        }

        $host = strtolower((string) parse_url($input, PHP_URL_HOST));
        if (! Str::contains($host, ['google.', 'goo.gl', 'g.co'])) {
            return null;   // yalnızca Google Haritalar
        }

        if (Str::contains($input, ['/maps/embed', 'output=embed'])) {
            return ['src' => static::https($input)];
        }

        if (in_array($host, ['maps.app.goo.gl', 'goo.gl', 'g.co'], true)) {
            $resolved = static::resolve($input);
            if (! $resolved) {
                return null;
            }
            $input = $resolved;
        }

        return static::parse($input);
    }

    /** Uzun bağlantıdan konum bilgisi */
    protected static function parse(string $url): ?array
    {
        $path = (string) parse_url($url, PHP_URL_PATH);   // ad içindeki %2F bölünmesin diye çözmeden önce eşle
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $name = null;
        if (preg_match('#/maps/(?:place|search)/([^/@]+)#', $path, $m)) {
            $name = static::clean(rawurldecode(str_replace('+', ' ', $m[1])));
        }

        // işaretlenen yerin kesin koordinatı (!3d enlem !4d boylam), yoksa görünüm merkezi (@enlem,boylam)
        $ll = null;
        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $url, $m)) {
            $ll = "{$m[1]},{$m[2]}";
        } elseif (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)(?:,(\d+(?:\.\d+)?)z)?/', $url, $m)) {
            $ll = "{$m[1]},{$m[2]}";
        }

        $q = $name ?: static::clean((string) ($query['q'] ?? $query['query'] ?? $query['daddr'] ?? ''));
        if ($q === '' && $ll === null && ! empty($query['ll'])) {
            $ll = (string) $query['ll'];
        }

        if ($q !== '' && $ll) {
            // ada göre ara, ama işaretlenen konumun çevresinde
            return ['q' => $q, 'll' => $ll];
        }
        if ($ll) {
            return ['q' => $ll];
        }

        return $q !== '' ? ['q' => $q] : null;
    }

    /** Kısa bağlantının gittiği uzun adres (bir kez çözülür, saklanır) */
    protected static function resolve(string $url): ?string
    {
        $key = 'maplink:'.md5($url);
        $hit = Cache::get($key);
        if ($hit !== null) {
            return $hit !== '' ? $hit : null;   // '' = yakın zamanda çözülemedi, tekrar denenmez
        }
        // çözülemezse 6 saat yeniden denenmez: Google yanıt vermediğinde iletişim sayfası her ziyarette beklemesin
        $fail = function () use ($key) {
            Cache::put($key, '', now()->addHours(6));

            return null;
        };

        try {
            $res = Http::connectTimeout(3)->timeout(5)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; site-map-preview)'])
                ->withOptions(['allow_redirects' => ['max' => 6, 'track_redirects' => true]])->get($url);
            $final = (string) $res->effectiveUri();
        } catch (Throwable) {
            return $fail();
        }

        // AB'de rıza sayfasına yönlenirse asıl adres "continue" parametresindedir
        if (Str::contains($final, 'consent.google.')) {
            parse_str((string) parse_url($final, PHP_URL_QUERY), $q);
            $final = (string) ($q['continue'] ?? '');
        }
        if (! Str::contains($final, '/maps')) {
            return $fail();
        }

        Cache::forever($key, $final);

        return $final;
    }

    protected static function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    }

    protected static function https(string $url): string
    {
        return preg_replace('#^http://#', 'https://', $url) ?? $url;
    }
}
