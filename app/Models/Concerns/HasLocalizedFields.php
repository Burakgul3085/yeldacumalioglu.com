<?php

namespace App\Models\Concerns;

/**
 * Çok dilli JSON alanları için yardımcı.
 * Modelde: protected array $localized = ['title', 'description'];
 */
trait HasLocalizedFields
{
    public function initializeHasLocalizedFields(): void
    {
        foreach ($this->localized ?? [] as $field) {
            $this->mergeCasts([$field => 'array']);
        }
    }

    /** $model->t('title') → aktif dildeki metin */
    public function t(string $field, ?string $locale = null): ?string
    {
        return tr($this->getAttribute($field), $locale);
    }

    /** JSON alanında arama: where('title->tr', 'like', ...) */
    public function scopeWhereLocalizedLike($query, string $field, string $term)
    {
        return $query->where(function ($q) use ($field, $term) {
            foreach (\App\Support\Locale::codes() as $code) {
                $q->orWhere("{$field}->{$code}", 'like', "%{$term}%");
            }
        });
    }
}
