<?php

namespace App\Support;

use App\Rules\FileSizeByType;
use Filament\Forms\Components\BaseFileUpload;
use Illuminate\Http\UploadedFile;

/**
 * Paneldeki tüm yükleme alanlarının ortak sınırları (KB).
 *
 * Zincirin her halkası aynı sayılardan beslenir:
 *  - alan sınırı (Filament maxSize / tarayıcıdaki ön kontrol),
 *  - Livewire geçici yükleme kuralı (config/livewire.php),
 *  - Media Library dosya sınırı (config/media-library.php),
 *  - PHP upload_max_filesize / post_max_size (public/.user.ini).
 */
final class Uploads
{
    public const IMAGE_KB = 30 * 1024;      // fotoğraf: 30 MB

    public const VIDEO_KB = 150 * 1024;     // video: 150 MB

    public const PDF_KB = 100 * 1024;       // PDF: 100 MB

    public const AUDIO_KB = 100 * 1024;     // ses: 100 MB

    public const DOCUMENT_KB = 100 * 1024;  // Word, ZIP vb. belge: 100 MB

    /** En büyük tek dosya: tüm türlerin en büyüğü. */
    public const MAX_KB = self::VIDEO_KB;

    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** Arşiv: fotoğraf, PDF, video, ses. */
    public const ARCHIVE_TYPES = ['image/*', 'application/pdf', 'video/*', 'audio/*'];

    /** Basın kiti: PDF, fotoğraf, ZIP, Word. */
    public const PRESSKIT_TYPES = [
        'application/pdf', 'image/jpeg', 'image/png', 'image/webp',
        'application/zip', 'application/x-zip-compressed',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public const SVG_MESSAGE = 'SVG dosyası bu alana yüklenemez (içine kod gömülebilir). Lütfen PNG, JPG ya da WEBP kullanın.';

    /** SVG mi? (türüne ya da uzantısına göre) */
    public static function isSvg(mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }
        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) $file->getClientOriginalExtension());

        return str_contains($mime, 'svg') || in_array($ext, ['svg', 'svgz'], true);
    }

    /**
     * Güvenlik: SVG içine betik gömülebilir ve dosya sitenin adresinden açılınca o betik çalışır.
     * SVG'yi açıkça kabul eden alan (ör. imza) dışındaki her yükleme alanında reddedilir.
     */
    public static function rejectSvgRule(BaseFileUpload $component): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($component) {
            if (in_array('image/svg+xml', (array) $component->getAcceptedFileTypes(), true)) {
                return;
            }
            foreach (is_array($value) ? $value : [$value] as $file) {
                if (self::isSvg($file)) {
                    $fail(self::SVG_MESSAGE);

                    return;
                }
            }
        };
    }

    /** Dosya türüne göre sınır (KB). */
    public static function limitFor(string $mime): int
    {
        return match (true) {
            str_starts_with($mime, 'image/') => self::IMAGE_KB,
            str_starts_with($mime, 'video/') => self::VIDEO_KB,
            str_starts_with($mime, 'audio/') => self::AUDIO_KB,
            $mime === 'application/pdf' => self::PDF_KB,
            default => self::DOCUMENT_KB,
        };
    }

    public static function kindLabel(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/') => 'Fotoğraflar',
            str_starts_with($mime, 'video/') => 'Videolar',
            str_starts_with($mime, 'audio/') => 'Ses dosyaları',
            $mime === 'application/pdf' => 'PDF dosyaları',
            default => 'Belgeler',
        };
    }

    public static function mb(int $kb): string
    {
        return intdiv($kb, 1024).' MB';
    }

    /** Karışık türlü alanlar için dosya başına tür bazlı sınır kuralı. */
    public static function perTypeRule(): FileSizeByType
    {
        return new FileSizeByType;
    }

    /**
     * Büyük görsel işlenirken (küçük boy üretme) bellek sınırını geçici olarak yükseltir.
     * Sınır zaten yüksekse ya da sınırsızsa (-1) dokunmaz.
     */
    public static function raiseMemoryLimit(string $to = '1024M'): void
    {
        $current = (string) ini_get('memory_limit');
        if ($current === '-1') {
            return;
        }
        $bytes = fn (string $v): int => (int) $v * match (strtoupper(substr(trim($v), -1))) {
            'G' => 1024 ** 3, 'M' => 1024 ** 2, 'K' => 1024, default => 1,
        };
        if ($bytes($current) < $bytes($to)) {
            @ini_set('memory_limit', $to);
        }
    }

    /** Alan başlığının yanında görünen kısa sınır notu. */
    public static function imageHint(): string
    {
        return 'JPG, PNG, WEBP · en fazla '.self::mb(self::IMAGE_KB);
    }

    public static function archiveHint(): string
    {
        return 'Fotoğraf '.self::mb(self::IMAGE_KB).' · PDF '.self::mb(self::PDF_KB).' · ses '.self::mb(self::AUDIO_KB).' · video '.self::mb(self::VIDEO_KB);
    }

    public static function presskitHint(): string
    {
        return 'PDF '.self::mb(self::PDF_KB).' · fotoğraf '.self::mb(self::IMAGE_KB).' · ZIP/Word '.self::mb(self::DOCUMENT_KB);
    }
}
