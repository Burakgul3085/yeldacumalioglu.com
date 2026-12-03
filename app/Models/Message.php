<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent_at' => 'datetime', 'read_at' => 'datetime', 'archived_at' => 'datetime'];

    public function scopeUnread($q)
    {
        return $q->whereNull('read_at')->whereNull('archived_at');
    }
}
