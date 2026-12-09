<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir bültenin bir aboneye gönderimi (gitti / hata) */
class NewsletterDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime'];

    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }
}
