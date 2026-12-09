<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Albümdeki tek bir kayıt: fotoğraf, belge, video ya da ses.
 * Türü yüklenen dosyadan kendiliğinden anlaşılır; tarih tek alana serbestçe yazılır ("2005", "Mayıs 2005", "1990'lar").
 */
class ArchiveItem extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasVisibility, HasWebMedia, LogsContentActivity {
        HasVisibility::canBeViewed as visibilityAllows;
    }

    protected $guarded = ['id'];

    protected array $localized = ['title', 'description'];

    protected string $slugFrom = 'slug_source';

    protected $casts = ['date' => 'date', 'is_featured' => 'boolean'];

    public const TYPES = [
        'photo' => 'Fotoğraf',
        'document' => 'Belge',
        'clipping' => 'Basın kupürü',
        'letter' => 'Mektup',
        'video' => 'Video',
        'audio' => 'Ses kaydı',
        'award' => 'Ödül / Plaket',
        'other' => 'Diğer',
    ];

    public const TYPES_EN = [
        'photo' => 'Photograph', 'document' => 'Document', 'clipping' => 'Press clipping', 'letter' => 'Letter',
        'video' => 'Video', 'audio' => 'Audio', 'award' => 'Award', 'other' => 'Other',
    ];

    public const PRECISIONS = [
        'day' => 'Tam tarih',
        'month' => 'Ay / yıl',
        'year' => 'Yalnızca yıl',
        'decade' => 'On yıl (ör. 1990\'lar)',
        'unknown' => 'Tarih bilinmiyor',
    ];

    public const DATE_HINT = 'Örn. 2005 · Mayıs 2005 · 12 Mayıs 2005 · 1990\'lar';

    protected const MONTHS = [
        'ocak' => 1, 'şubat' => 2, 'subat' => 2, 'mart' => 3, 'nisan' => 4, 'mayıs' => 5, 'mayis' => 5, 'haziran' => 6,
        'temmuz' => 7, 'ağustos' => 8, 'agustos' => 8, 'eylül' => 9, 'eylul' => 9, 'ekim' => 10, 'kasım' => 11, 'kasim' => 11,
        'aralık' => 12, 'aralik' => 12,
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6, 'july' => 7,
        'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
    ];

    protected static function booted(): void
    {
        static::saved(fn () => request_memo_forget('archive-public'));
        static::deleted(fn () => request_memo_forget('archive-public'));
        // video bağlantısı girilmişse kayıt bir videodur
        static::saving(function (self $item) {
            if (filled($item->embed_url)) {
                $item->type = 'video';
            } elseif ($item->isDirty('embed_url') && $item->type === 'video' && ($file = $item->exists ? $item->firstFile() : null)) {
                $item->type = static::typeFor($file->mime_type);
            }
        });
    }

    public function registerMediaCollections(): void
    {
        // Arşiv dosyaları herkese açık klasörde değil, korumalı "archive" diskinde tutulur.
        $this->addMediaCollection('files')->useDisk('archive');
    }

    public function collections()
    {
        return $this->belongsToMany(ArchiveCollection::class, 'archive_collection_item')->withPivot('sort');
    }

    public function people()
    {
        return $this->belongsToMany(Person::class);
    }

    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    /* ------------------------------------------------------------------ görünürlük */

    /**
     * Sitede listelenebilir kayıtlar: kayıt açık ve içinde bulunduğu albümlerden en az biri herkese açık
     * (albümü olmayan eski kayıtlar kendi ayarına göre).
     */
    public function scopeOnSite(Builder $q): Builder
    {
        return $q->where('archive_items.visibility', 'public')->where(fn ($w) => $w
            ->whereHas('collections', fn ($c) => $c->where('archive_collections.visibility', 'public'))
            ->orWhereDoesntHave('collections'));
    }

    /**
     * Ziyaretçi bu kaydı görebilir mi? Kayıt "sadece ben" değilse, albümünün ayarı belirler:
     * açık albüm → herkes; gizli bağlantılı albüm → albümün bağlantısını bilen; "sadece ben" albümü → kimse.
     */
    public function canBeViewed(?string $token = null): bool
    {
        if (auth()->check()) {
            return true;
        }
        if ($this->visibility === 'private') {
            return false;
        }
        $albums = $this->collections;
        if ($albums->isEmpty()) {
            return $this->visibilityAllows($token);
        }

        return $albums->contains(fn (ArchiveCollection $a) => $a->canBeViewed($token));
    }

    /** Herkese açık mı (kendisi açık ve albümlerinden biri herkese açık)? */
    public function isOnSite(): bool
    {
        return $this->visibility === 'public'
            && ($this->collections->isEmpty() || $this->collections->contains(fn (ArchiveCollection $a) => $a->visibility === 'public'));
    }

    /* ------------------------------------------------------------------ tarih */

    /** Paneldeki tek "Tarih" alanı: okurken Türkçe yazar, yazarken çözümler. */
    protected function dateText(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->dateLabel('tr'),
            set: function ($value) {
                $parsed = static::parseDate((string) $value);

                return $parsed === false ? [] : ['date' => $parsed[0], 'date_precision' => $parsed[1]];
            },
        );
    }

    /**
     * Serbest tarih yazımını çözümler. Boş → [null, 'unknown']; anlaşılamazsa false.
     *
     * @return array{0: ?string, 1: string}|false
     */
    public static function parseDate(?string $text): array|false
    {
        $s = trim(str_replace(['İ', 'I', '’', '´', '`'], ['i', 'ı', "'", "'", "'"], (string) $text));
        $s = preg_replace('/\s+/u', ' ', mb_strtolower($s, 'UTF-8'));
        if ($s === '') {
            return [null, 'unknown'];
        }

        $ok = fn (int $y) => $y >= 1850 && $y <= (int) date('Y') + 1;
        $ymd = fn (int $y, int $m = 1, int $d = 1) => sprintf('%04d-%02d-%02d', $y, $m, $d);
        $day = fn (int $y, int $m, int $d) => $ok($y) && checkdate($m, $d, $y) ? [$ymd($y, $m, $d), 'day'] : false;
        $month = fn (int $y, int $m) => $ok($y) && $m >= 1 && $m <= 12 ? [$ymd($y, $m), 'month'] : false;

        return match (true) {
            (bool) preg_match('/^(\d{4}) ?\'? ?(lar|ler|s)$/u', $s, $m) => $ok((int) $m[1]) ? [$ymd(intdiv((int) $m[1], 10) * 10), 'decade'] : false,
            (bool) preg_match('/^\d{4}$/', $s) => $ok((int) $s) ? [$ymd((int) $s), 'year'] : false,
            (bool) preg_match('/^(\d{1,2})[.\/-](\d{4})$/', $s, $m) => $month((int) $m[2], (int) $m[1]),
            (bool) preg_match('/^(\d{4})-(\d{1,2})$/', $s, $m) => $month((int) $m[1], (int) $m[2]),
            (bool) preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})$/', $s, $m) => $day((int) $m[3], (int) $m[2], (int) $m[1]),
            (bool) preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m) => $day((int) $m[1], (int) $m[2], (int) $m[3]),
            (bool) preg_match('/^(?:(\d{1,2})\.? )?(\p{L}+),? (\d{4})$/u', $s, $m) && isset(self::MONTHS[$m[2]]) => $m[1] !== ''
                ? $day((int) $m[3], self::MONTHS[$m[2]], (int) $m[1])
                : $month((int) $m[3], self::MONTHS[$m[2]]),
            default => false,
        };
    }

    public function dateLabel(?string $locale = null): ?string
    {
        if (! $this->date || $this->date_precision === 'unknown') {
            return null;
        }
        $locale ??= app()->getLocale();
        $d = Carbon::parse($this->date)->locale($locale);

        return match ($this->date_precision) {
            'decade' => (intdiv($d->year, 10) * 10).($locale === 'tr' ? "'lar" : 's'),
            'year' => (string) $d->year,
            'month' => $d->translatedFormat('F Y'),
            default => $d->translatedFormat('j F Y'),
        };
    }

    /* ------------------------------------------------------------------ dosyalar */

    /** Adres için kaynak: başlık, yoksa "kayit" (kayit, kayit-2…) */
    protected function slugSource(): Attribute
    {
        return Attribute::get(fn () => trim((string) $this->t('title', 'tr')) ?: 'kayit');
    }

    public function typeLabel(): string
    {
        return app()->getLocale() === 'en' ? (self::TYPES_EN[$this->type] ?? $this->type) : (self::TYPES[$this->type] ?? $this->type);
    }

    /** Yüklenen ilk dosyaya (yoksa video bağlantısına) göre tür */
    public static function typeFor(?string $mime, bool $hasEmbed = false): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') => 'photo',
            str_starts_with((string) $mime, 'video/') => 'video',
            str_starts_with((string) $mime, 'audio/') => 'audio',
            $mime !== null && $mime !== '' => 'document',
            $hasEmbed => 'video',
            default => 'photo',
        };
    }

    public function firstFile(): ?Media
    {
        return $this->getMedia('files')->first();
    }

    public function fileUrl(Media $media, ?string $conversion = null, ?string $token = null): string
    {
        $token ??= $this->visibility === 'unlisted' ? $this->share_token : null;

        return route('archive.file', array_filter(['media' => $media->uuid, 'conversion' => $conversion, 'k' => $token]));
    }

    public function previewUrl(string $conversion = 'medium', ?string $token = null): ?string
    {
        $media = $this->getMedia('files')->first(fn ($m) => $m->hasGeneratedConversion($conversion));

        return $media ? $this->fileUrl($media, $conversion, $token) : null;
    }

    /** Görselin oranı (genişlik / yükseklik); yükleme sırasında kaydedilir, yoksa 4:5 varsayılır. */
    public function ratio(): float
    {
        $m = $this->getMedia('files')->first(fn ($m) => str_starts_with((string) $m->mime_type, 'image/'));
        $w = (int) ($m?->getCustomProperty('width') ?? 0);
        $h = (int) ($m?->getCustomProperty('height') ?? 0);

        return $w > 0 && $h > 0 ? round($w / $h, 4) : 0.8;
    }

    public function isImage(): bool
    {
        return (bool) $this->getMedia('files')->first(fn ($m) => str_starts_with((string) $m->mime_type, 'image/'));
    }

    /** YouTube / Vimeo bağlantısını gömülebilir adrese çevirir. */
    public function embedSrc(): ?string
    {
        $u = (string) $this->embed_url;

        return match (true) {
            (bool) preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $u, $m) => 'https://www.youtube-nocookie.com/embed/'.$m[1],
            (bool) preg_match('~vimeo\.com/(?:video/)?(\d+)~', $u, $m) => 'https://player.vimeo.com/video/'.$m[1].'?dnt=1',
            default => null,
        };
    }
}
