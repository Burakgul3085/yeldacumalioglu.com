<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\HtmlString;

/**
 * Tüm e-postaların ortak kimliği: üst bant (monogram, site adı, unvan), alt bölüm (kapanış cümlesi,
 * paneldeki sosyal medya hesapları, adres / telefon / e-posta / web). Değerler Site ayarlarından gelir;
 * e-postanın dili (TR/EN) neyse metinler o dilde basılır.
 *
 * Görseller public/images/mail altında PNG'dir: Gmail ve Outlook SVG göstermez.
 */
class MailBrand
{
    public const INK = '#17130F';

    public const PAPER = '#F3EEE4';

    public const PAPER_2 = '#EAE2D2';

    public const CARD = '#FBF8F2';

    public const GOLD = '#A8864A';

    public const GOLD_LIGHT = '#D9B77A';

    public const WINE = '#6E1A1F';

    public const TEXT = '#4A433A';

    public const MUTED = '#847969';

    public const SERIF = "'Cormorant Garamond', Georgia, 'Times New Roman', serif";

    public const SANS = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";

    /** Ayarlarda platformu olan ve simgesi bulunan sosyal medya hesapları */
    public const PLATFORMS = ['instagram', 'x', 'facebook', 'youtube', 'linkedin', 'tiktok', 'spotify', 'web'];

    public static function siteName(): string
    {
        return (string) (setting('general.site_name') ?: config('app.name'));
    }

    public static function tagline(): ?string
    {
        return tr(setting('general.tagline')) ?: null;
    }

    /** Kapanış cümlesi; *kelime* vurgulu (şarap rengi, italik) */
    public static function motto(): HtmlString
    {
        $motto = tr(setting('footer.motto')) ?: __('site.footer.motto');
        $html = preg_replace('/\*(.+?)\*/u', '<em style="font-style:italic;color:'.self::WINE.'">$1</em>', e($motto));

        return new HtmlString($html);
    }

    public static function home(): string
    {
        return app()->getLocale() === 'en' && (bool) setting('general.en_enabled', true)
            ? url('/en')
            : url('/');
    }

    public static function domain(): string
    {
        return (string) preg_replace('#^www\.#', '', (string) parse_url(config('app.url'), PHP_URL_HOST));
    }

    /** Monogram görseli (ayarlardaki monogram için hazır görsel yoksa null → metinle çizilir) */
    public static function monogram(bool $light = true): ?string
    {
        $text = (string) setting('general.monogram', 'YC');
        $file = 'images/mail/monogram-'.$text.($light ? '-light' : '').'.png';

        return File::exists(public_path($file)) ? asset($file) : null;
    }

    public static function monogramText(): string
    {
        return (string) setting('general.monogram', 'YC');
    }

    public static function image(string $name): string
    {
        return asset('images/mail/'.$name.'.png');
    }

    /** @return array<int, array{platform: string, label: string, url: string, icon: string}> */
    public static function socials(): array
    {
        return collect(setting('social.accounts', []))
            ->filter(fn ($a) => ! empty($a['url']))
            ->map(function ($a) {
                $platform = in_array($a['platform'] ?? null, self::PLATFORMS, true) ? $a['platform'] : 'web';

                return [
                    'platform' => $platform,
                    'label' => (string) ($a['label'] ?? '') ?: ucfirst($platform),
                    'url' => (string) $a['url'],
                    'icon' => self::image('social-'.$platform),
                ];
            })
            ->values()->all();
    }

    /** @return array<int, array{icon: string, text: string, url: ?string}> */
    public static function contacts(): array
    {
        $rows = [];
        if ($address = tr(setting('contact.address'))) {
            // panelde "\n" ile yazılan satırlar tek satırda, virgülle
            $address = trim(preg_replace('/\s*(\\\\n|\R)\s*/u', ', ', $address), ', ');
            $map = setting('contact.map_url');
            $rows[] = ['icon' => self::image('icon-pin'), 'text' => $address, 'url' => $map ?: null];
        }
        if ($phone = setting('contact.phone')) {
            $rows[] = ['icon' => self::image('icon-phone'), 'text' => $phone, 'url' => 'tel:'.preg_replace('/[^\d+]/', '', $phone)];
        }
        if ($email = setting('contact.email')) {
            $rows[] = ['icon' => self::image('icon-mail'), 'text' => $email, 'url' => 'mailto:'.$email];
        }
        $rows[] = ['icon' => self::image('icon-web'), 'text' => self::domain() ?: self::home(), 'url' => self::home()];

        return $rows;
    }

    /** Panelden yüklenen imza (yalnızca PNG/JPG: e-posta programları SVG göstermez) */
    public static function signature(): ?string
    {
        $path = setting('media.signature');

        return $path && preg_match('/\.(png|jpe?g|gif|webp)$/i', $path) ? storage_url($path) : null;
    }
}
