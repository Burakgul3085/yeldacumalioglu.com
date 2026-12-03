<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\HasWebMedia;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class ArchiveCollection extends Model implements HasMedia
{
    use HasLocalizedFields, HasSlug, HasVisibility, HasWebMedia, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title', 'description'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
    }

    public function items()
    {
        return $this->belongsToMany(ArchiveItem::class, 'archive_collection_item');
    }
}
