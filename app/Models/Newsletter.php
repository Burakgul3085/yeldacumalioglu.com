<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Panelden yazılan toplu e-posta (bülten) */
class Newsletter extends Model
{
    public const AUDIENCES = [
        'all' => 'Tüm aktif aboneler',
        'tr' => 'Yalnızca Türkçe aboneler',
        'en' => 'Yalnızca İngilizce aboneler',
        'selected' => 'Seçtiğim aboneler',
    ];

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'draft', 'audience' => 'all'];

    protected $casts = ['subscriber_ids' => 'array', 'sent_at' => 'datetime'];

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** Bu gönderimin ulaşacağı aktif aboneler */
    public function audienceQuery(): Builder
    {
        return static::audienceFor($this->audience, (array) $this->subscriber_ids);
    }

    public static function audienceFor(?string $audience, array $ids = []): Builder
    {
        $q = Subscriber::query()->active();

        return match ($audience) {
            'tr', 'en' => $q->where('locale', $audience),
            'selected' => $q->whereKey($ids ?: [0]),
            default => $q,
        };
    }

    public function pendingCount(): int
    {
        return max(0, $this->recipients_count - $this->sent_count - $this->failed_count);
    }
}
