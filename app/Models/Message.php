<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent_at' => 'datetime', 'read_at' => 'datetime', 'replied_at' => 'datetime', 'archived_at' => 'datetime'];

    public function scopeUnread($q)
    {
        return $q->whereNull('read_at')->whereNull('archived_at');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(MessageReply::class)->latest();
    }
}
