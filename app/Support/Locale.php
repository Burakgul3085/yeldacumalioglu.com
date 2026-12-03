<?php

namespace App\Support;

class Locale
{
    public const DEFAULT = 'tr';

    /** Desteklenen diller ve görünen adları */
    public const SUPPORTED = [
        'tr' => 'Türkçe',
        'en' => 'English',
    ];

    public static function codes(): array
    {
        return array_keys(self::SUPPORTED);
    }

    /**
     * Mevcut URL'nin diğer dildeki karşılığı.
     */
    public static function switchUrl(string $target): string
    {
        $route = request()->route();
        if (! $route || ! $route->getName()) {
            return $target === self::DEFAULT ? url('/') : url('/'.$target);
        }

        $name = preg_replace('/^(tr|en)\./', '', $route->getName());

        try {
            return route($target.'.'.$name, $route->parameters());
        } catch (\Throwable) {
            return $target === self::DEFAULT ? url('/') : url('/'.$target);
        }
    }
}
