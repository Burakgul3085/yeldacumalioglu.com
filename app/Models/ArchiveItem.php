<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class ArchiveItem extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasVisibility, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title', 'description'];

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

    public function registerMediaCollections(): void
    {
        // Arşiv dosyaları herkese açık klasörde değil, korumalı "archive" diskinde tutulur.
        $this->addMediaCollection('files')->useDisk('archive');
    }

    public function collections()
    {
        return $this->belongsToMany(ArchiveCollection::class, 'archive_collection_item');
    }

    /** Bu öğeye bağlanmış Basında kayıtları (ör. kupürün yayımlandığı haber) */
    public function pressItems()
    {
        return $this->hasMany(PressItem::class);
    }

    /** Arşiv numarası: "No. 007" */
    public function accession(): string
    {
        return str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function people()
    {
        return $this->belongsToMany(Person::class);
    }

    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function typeLabel(): string
    {
        return app()->getLocale() === 'en' ? (self::TYPES_EN[$this->type] ?? $this->type) : (self::TYPES[$this->type] ?? $this->type);
    }

    public function dateLabel(): ?string
    {
        if (! $this->date || $this->date_precision === 'unknown') {
            return null;
        }
        $d = $this->date->locale(app()->getLocale());

        return match ($this->date_precision) {
            'decade' => (intdiv($d->year, 10) * 10).(app()->getLocale() === 'tr' ? "'lar" : 's'),
            'year' => (string) $d->year,
            'month' => $d->translatedFormat('F Y'),
            default => $d->translatedFormat('j F Y'),
        };
    }

    public function fileUrl(\Spatie\MediaLibrary\MediaCollections\Models\Media $media, ?string $conversion = null): string
    {
        $params = ['media' => $media->uuid, 'conversion' => $conversion];
        if ($this->visibility === 'unlisted') {
            $params['k'] = $this->share_token;
        }

        return route('archive.file', array_filter($params));
    }

    public function previewUrl(string $conversion = 'medium'): ?string
    {
        $media = $this->getMedia('files')->first(fn ($m) => $m->hasGeneratedConversion($conversion));

        return $media ? $this->fileUrl($media, $conversion) : null;
    }
}
