<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class PressItem extends Model implements HasMedia
{
    use HasLocalizedFields, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title', 'excerpt', 'quote'];

    protected $casts = ['published_on' => 'date', 'is_featured' => 'boolean', 'is_published' => 'boolean'];

    public const TYPES = [
        'interview' => 'Röportaj',
        'news' => 'Haber',
        'article' => 'Makale',
        'tv' => 'Televizyon',
        'radio' => 'Radyo',
        'podcast' => 'Podcast',
    ];

    public const TYPES_EN = [
        'interview' => 'Interview', 'news' => 'News', 'article' => 'Article', 'tv' => 'Television',
        'radio' => 'Radio', 'podcast' => 'Podcast',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('clipping');
    }

    public function archiveItem()
    {
        return $this->belongsTo(ArchiveItem::class);
    }

    public function scopePublished($q)
    {
        return $q->where('is_published', true);
    }

    public function typeLabel(): string
    {
        return app()->getLocale() === 'en' ? (self::TYPES_EN[$this->type] ?? $this->type) : (self::TYPES[$this->type] ?? $this->type);
    }
}
