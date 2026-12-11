<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class Book extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['description', 'excerpt', 'story'];

    protected $casts = [
        'purchase_links' => 'array',
        'seo' => 'array',
        'published_on' => 'date',
        'is_own' => 'boolean',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('back_cover')->singleFile();
    }

    public function imprint()
    {
        return $this->belongsTo(Imprint::class);
    }

    public function contributors()
    {
        return $this->hasMany(BookContributor::class)->orderBy('sort');
    }

    public function people()
    {
        return $this->belongsToMany(Person::class)->withPivot('role', 'sort')->orderByPivot('sort');
    }

    public function authors()
    {
        return $this->people()->wherePivot('role', 'author');
    }

    public function tags()
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function scopePublished($q)
    {
        return $q->where('is_published', true);
    }

    public function authorNames(): string
    {
        return $this->people->where('pivot.role', 'author')->pluck('name')->join(', ');
    }

    public function coverColor(): string
    {
        return $this->cover_color ?: ($this->imprint?->color ?? '#6E1A1F');
    }
}
