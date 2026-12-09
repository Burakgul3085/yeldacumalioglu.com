<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedFields;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\LogsContentActivity;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasLocalizedFields, HasSlug, LogsContentActivity;

    protected $guarded = ['id'];

    protected array $localized = ['title'];

    protected $casts = [
        'blocks' => 'array',
        'seo' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public const TEMPLATES = [
        'home' => 'Ana sayfa',
        'default' => 'Standart sayfa',
    ];

    public function scopePublished($q)
    {
        return $q->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** Gizlenmemiş bloklar */
    public function visibleBlocks(): array
    {
        return collect($this->blocks ?? [])
            ->filter(fn ($b) => ! ($b['data']['hidden'] ?? false))
            ->values()->all();
    }

    public static function home(): ?self
    {
        return static::query()->where('template', 'home')->published()->orderBy('sort')->first();
    }

    /** Panel için ana sayfa kaydı (yayında olmasa da); istek başına bir kez sorgulanır. */
    public static function homePage(): ?self
    {
        return once(fn () => static::query()->where('template', 'home')->orderByDesc('is_published')->orderBy('sort')->first());
    }
}
