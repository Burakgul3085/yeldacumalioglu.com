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
            // yalnızca adresteki parametreler; route defaults (ör. legal 'type') sorgu dizesine eklenmesin
            return route($target.'.'.$name, array_intersect_key($route->parameters(), array_flip($route->parameterNames())));
        } catch (\Throwable) {
            return $target === self::DEFAULT ? url('/') : url('/'.$target);
        }
    }
}
