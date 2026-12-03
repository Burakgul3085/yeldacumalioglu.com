<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class Person extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasWebMedia, LogsContentActivity;

    protected $table = 'people';

    protected $guarded = ['id'];

    protected string $slugFrom = 'name';

    protected array $localized = ['bio'];

    protected $casts = ['is_discovery' => 'boolean', 'is_active' => 'boolean'];

    public const ROLES = [
        'author' => 'Yazar',
        'translator' => 'Çevirmen',
        'illustrator' => 'Çizer',
        'editor' => 'Editör',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    public function books()
    {
        return $this->belongsToMany(Book::class)->withPivot('role', 'sort');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
