<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent_at' => 'datetime', 'confirmed_at' => 'datetime', 'confirmation_sent_at' => 'datetime', 'unsubscribed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Subscriber $s) => $s->token ??= Str::random(48));
    }

    /** Bülten gönderilecekler: e-postasını onaylamış ve ayrılmamış */
    public function scopeActive($q)
    {
        return $q->whereNull('unsubscribed_at')->whereNotNull('confirmed_at');
    }

    public function scopePending($q)
    {
        return $q->whereNull('unsubscribed_at')->whereNull('confirmed_at');
    }

    public function status(): string
    {
        return match (true) {
            $this->unsubscribed_at !== null => 'left',
            $this->confirmed_at === null => 'pending',
            default => 'active',
        };
    }
}
