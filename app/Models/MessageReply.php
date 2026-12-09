<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Panelden bir iletişim mesajına yazılan ve e-postayla gönderilen yanıt */
class MessageReply extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
