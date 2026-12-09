<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public const CACHE_KEY = 'site-settings';

    /**
     * Tüm ayarlar. Önbellekten bir istekte yalnızca bir kez okunur (sayfa başına onlarca setting() çağrısı
     * tek sorgu olur); kaydedilince hem önbellek hem bu isteklik kopya temizlenir.
     */
    public static function all_(): array
    {
        return request_memo('site-settings', fn () => Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')
            ->map(fn ($v) => is_string($v) ? json_decode($v, true) : $v)->all()));
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        request_memo_forget('site-settings');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(static::all_(), $key, $default);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        static::flush();
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }
}
