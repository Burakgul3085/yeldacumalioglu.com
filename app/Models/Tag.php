<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasLocalizedFields;

    protected $guarded = ['id'];

    protected array $localized = ['name'];

    public const TYPES = [
        'genre' => 'Kitap türü',
        'post' => 'Yazı etiketi',
        'archive' => 'Arşiv etiketi',
    ];

    protected static function booted(): void
    {
        static::saving(function (Tag $tag) {
            if (blank($tag->slug)) {
                $tag->slug = Str::slug($tag->name['tr'] ?? (string) reset($tag->name), '-', 'tr');
            }
        });
    }

    public function books()
    {
        return $this->morphedByMany(Book::class, 'taggable');
    }

    public function posts()
    {
        return $this->morphedByMany(Post::class, 'taggable');
    }

    public function archiveItems()
    {
        return $this->morphedByMany(ArchiveItem::class, 'taggable');
    }
}
