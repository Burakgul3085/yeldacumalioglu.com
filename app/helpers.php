<?php

use App\Models\Setting;
use App\Support\Locale;
use App\Support\PageTexts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

if (! function_exists('tr')) {
    /**
     * Çok dilli bir değerden aktif dildeki metni döndürür (yoksa Türkçeye düşer).
     */
    function tr(mixed $value, ?string $locale = null): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : $value;
        }
        if (! is_array($value)) {
            return (string) $value;
        }

        $locale ??= app()->getLocale();
        $text = $value[$locale] ?? null;

        if (blank($text)) {
            $text = $value[Locale::DEFAULT] ?? collect($value)->first(fn ($v) => filled($v));
        }

        return is_string($text) ? $text : null;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('lroute')) {
    /**
     * Aktif dile göre rota üretir: TR önek almaz, EN /en altındadır.
     */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route($locale.'.'.$name, $parameters);
    }
}

if (! function_exists('emphasis')) {
    /**
     * *yıldız* arasındaki metni vurgu (<em>) yapar; geri kalanı kaçışlanır.
     */
    function emphasis(?string $text, string $tag = 'em'): HtmlString
    {
        $safe = e((string) $text);
        $html = preg_replace('/\*(.+?)\*/u', "<{$tag}>$1</{$tag}>", $safe);

        return new HtmlString($html);
    }
}

if (! function_exists('safe_html')) {
    /**
     * Güvenlik: panelde metin editörüyle yazılan HTML siteye basılmadan önce temizlenir
     * (betik, olay öznitelikleri, javascript: bağlantıları atılır; başlık, liste, bağlantı, görsel kalır).
     * Editör kutusu atlatılıp doğrudan zararlı HTML gönderilse de sitede çalışmaz.
     */
    function safe_html(mixed $html): HtmlString
    {
        $html = trim((string) $html);

        return new HtmlString($html === '' ? '' : Str::sanitizeHtml($html));
    }
}

if (! function_exists('roman')) {
    function roman(int $number, bool $lower = false): string
    {
        $map = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90,
            'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
        $out = '';
        foreach ($map as $r => $v) {
            while ($number >= $v) {
                $out .= $r;
                $number -= $v;
            }
        }

        return $lower ? strtolower($out) : $out;
    }
}

if (! function_exists('storage_url')) {
    function storage_url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}

if (! function_exists('social_handle')) {
    /**
     * Sosyal medya adresinden okunur bir kullanıcı adı üretir:
     * instagram.com/yeldac7 → @yeldac7 · linkedin.com/in/ad-soyad-123 → in/ad-soyad-123
     */
    function social_handle(?string $url): string
    {
        $path = trim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        if ($path === '') {
            return (string) preg_replace('/^www\./', '', (string) parse_url((string) $url, PHP_URL_HOST));
        }
        $host = (string) parse_url((string) $url, PHP_URL_HOST);

        return str_contains($host, 'linkedin.') ? $path : '@'.ltrim(explode('/', $path)[0], '@');
    }
}

if (! function_exists('logo_height')) {
    /**
     * Farklı oranlardaki logoları optik olarak eşitlemek için yükseklik (px):
     * dar/uzun logolar daha yüksek, geniş logolar daha alçak çizilir (eşit görsel alan).
     */
    function logo_height($media, int $base = 46, int $min = 26, int $max = 60): int
    {
        $size = $media && is_file($media->getPath()) ? @getimagesize($media->getPath()) : null;
        if (! $size || ! $size[1]) {
            return $base;
        }

        return (int) max($min, min($max, round($base / sqrt($size[0] / $size[1]))));
    }
}

if (! function_exists('is_dark_color')) {
    /** Renk koyu mu? (algısal parlaklık) — koyu zeminlerde açık logo/yazı seçmek için. */
    function is_dark_color(?string $hex): bool
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! ctype_xdigit($hex) || strlen($hex) !== 6) {
            return true;
        }
        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 150;
    }
}

if (! function_exists('request_memo')) {
    /**
     * Bir değeri istek boyunca bir kez hesaplar (aynı sayfada tekrar tekrar sorulan ayar/sorgu için).
     * Uygulama kabına "scoped" bağlanır: her istekte, kuyruk işinde ve testte sıfırdan başlar.
     */
    function request_memo(string $key, Closure $resolve): mixed
    {
        $abstract = 'request-memo.'.$key;
        $app = app();
        if (! $app->bound($abstract)) {
            $app->scoped($abstract, fn () => $resolve());
        }

        return $app->make($abstract);
    }
}

if (! function_exists('request_memo_forget')) {
    /** request_memo ile tutulan değeri bırakır; bir sonraki çağrıda yeniden hesaplanır */
    function request_memo_forget(string $key): void
    {
        app()->forgetInstance('request-memo.'.$key);
    }
}

if (! function_exists('page_text')) {
    /** Bölüm sayfasının başlığı / giriş cümlesi (panelden değiştirilebilir; bkz. App\Support\PageTexts). */
    function page_text(string $section, string $field, array $replace = []): string
    {
        return PageTexts::get($section, $field, $replace);
    }
}

if (! function_exists('plain_text')) {
    /**
     * Zengin metni tek satır düz metne çevirir. Paragraf ve satır sonları boşluk olur;
     * böylece "cümle.</p><p>Yeni" özetlerde "cümle.Yeni" diye bitişmez.
     */
    function plain_text(?string $html): string
    {
        $html = preg_replace('~<(br|/p|/h[1-6]|/li|/blockquote|/div)\b[^>]*>~i', '$0 ', (string) $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
