<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent_at' => 'datetime', 'unsubscribed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Subscriber $s) => $s->token ??= Str::random(48));
    }

    public function scopeActive($q)
    {
        return $q->whereNull('unsubscribed_at');
    }
}
