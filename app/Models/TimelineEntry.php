<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class TimelineEntry extends Model implements HasMedia
{
    use HasLocalizedFields, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['period', 'title', 'body', 'detail', 'image_caption', 'quote'];

    protected $casts = ['is_active' => 'boolean', 'gallery' => 'array'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    /** Ek fotoğraflar: [['url' => …, 'caption' => …]] (dosyası silinmiş olanlar atlanır) */
    public function galleryItems(): array
    {
        return collect($this->gallery ?? [])
            ->filter(fn ($g) => filled($g['image'] ?? null) && \Illuminate\Support\Facades\Storage::disk('public')->exists($g['image']))
            ->map(fn ($g) => ['url' => storage_url($g['image']), 'caption' => tr($g['caption'] ?? null)])
            ->values()->all();
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }
}
