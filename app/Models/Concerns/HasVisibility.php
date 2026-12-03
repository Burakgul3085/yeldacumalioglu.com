<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Arşiv görünürlüğü:
 *  public   → herkese açık, listelerde görünür
 *  unlisted → listelerde görünmez, yalnızca gizli bağlantıyı bilen görür
 *  private  → yalnızca yönetici (giriş yapmış kullanıcı) görür
 */
trait HasVisibility
{
    public const VISIBILITIES = [
        'public' => 'Herkese açık',
        'unlisted' => 'Gizli bağlantı',
        'private' => 'Sadece ben',
    ];

    public static function bootHasVisibility(): void
    {
        static::saving(function ($model) {
            if ($model->visibility === 'unlisted' && blank($model->share_token)) {
                $model->share_token = Str::random(32);
            }
        });
    }

    public function scopePublic($q)
    {
        return $q->where('visibility', 'public');
    }

    public function canBeViewed(?string $token = null): bool
    {
        if (auth()->check()) {
            return true;
        }

        return match ($this->visibility) {
            'public' => true,
            'unlisted' => $token !== null && hash_equals((string) $this->share_token, $token),
            default => false,
        };
    }
}
