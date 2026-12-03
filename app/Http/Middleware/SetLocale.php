<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = Locale::DEFAULT): Response
    {
        if (! array_key_exists($locale, Locale::SUPPORTED)) {
            $locale = Locale::DEFAULT;
        }

        // İngilizce sürüm panelden kapatıldıysa Türkçeye yönlendir
        if ($locale !== Locale::DEFAULT && ! setting('general.en_enabled', true)) {
            return redirect()->to(Locale::switchUrl(Locale::DEFAULT));
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
