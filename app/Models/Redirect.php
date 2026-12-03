<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(fn (Redirect $r) => $r->from_path = '/'.ltrim(parse_url($r->from_path, PHP_URL_PATH) ?: $r->from_path, '/'));
        static::saved(fn () => Cache::forget('redirects'));
        static::deleted(fn () => Cache::forget('redirects'));
    }

    public static function map(): array
    {
        return Cache::rememberForever('redirects', fn () => static::query()->where('is_active', true)
            ->get(['id', 'from_path', 'to_url', 'status_code'])->keyBy('from_path')->toArray());
    }
}
