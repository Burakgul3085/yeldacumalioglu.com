<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class Event extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title', 'description'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_published' => 'boolean'];

    public const TYPES = [
        'talk' => 'Söyleşi',
        'fair' => 'Kitap fuarı',
        'award' => 'Ödül',
        'signing' => 'İmza günü',
        'panel' => 'Panel',
        'launch' => 'Lansman',
    ];

    public const TYPES_EN = [
        'talk' => 'Talk', 'fair' => 'Book fair', 'award' => 'Award', 'signing' => 'Signing',
        'panel' => 'Panel', 'launch' => 'Launch',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
    }

    public function scopePublished($q)
    {
        return $q->where('is_published', true);
    }

    public function scopeUpcoming($q)
    {
        return $q->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at');
    }

    public function scopePast($q)
    {
        return $q->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at');
    }

    public function isUpcoming(): bool
    {
        return $this->starts_at->gte(now()->startOfDay());
    }

    public function typeLabel(): string
    {
        return app()->getLocale() === 'en' ? (self::TYPES_EN[$this->type] ?? $this->type) : (self::TYPES[$this->type] ?? $this->type);
    }
}
