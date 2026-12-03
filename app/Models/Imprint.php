<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class Imprint extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected string $slugFrom = 'name';

    protected array $localized = ['tagline', 'description', 'story'];

    protected $casts = ['socials' => 'array', 'seo' => 'array', 'is_active' => 'boolean'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('logo_dark')->singleFile();
        $this->addMediaCollection('cover')->singleFile();
    }

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function spineLabel(): string
    {
        return $this->short_name ?: $this->name;
    }
}
