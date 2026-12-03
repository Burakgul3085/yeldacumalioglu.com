<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Slug boşsa kaynak alandan (Türkçe karakterleri dönüştürerek) üretir ve benzersiz yapar.
 * Modelde: protected string $slugFrom = 'title';
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            if (blank($model->slug)) {
                $source = $model->getAttribute($model->slugFrom ?? 'title');
                $source = is_array($source) ? ($source['tr'] ?? reset($source)) : $source;
                $model->slug = static::uniqueSlug((string) $source, $model->getKey());
            } else {
                $model->slug = Str::slug($model->slug, '-', 'tr');
            }
        });
    }

    public static function uniqueSlug(string $source, mixed $ignoreId = null): string
    {
        $base = Str::slug($source, '-', 'tr') ?: Str::lower(Str::random(8));
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
