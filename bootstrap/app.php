<?php

use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [HandleRedirects::class], append: [SecurityHeaders::class]);
        // Güvenlik: site önünde ara sunucu (yük dengeleyici, Cloudflare) yoksa hiçbir X-Forwarded-* başlığına
        // güvenilmez; aksi hâlde herkes sahte başlıkla bağlantıları (şifre sıfırlama, site haritası) başka alan
        // adına çevirebilir ve IP'ye bağlı deneme sınırlarını aşabilirdi. Ara sunucu eklenirse .env'de
        // TRUSTED_PROXIES=10.0.0.1,10.0.0.2 gibi yalnızca onun adresi yazılır.
        if ($proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))))) {
            $middleware->trustProxies(at: $proxies);
        }
        // Yalnızca sitenin kendi alan adına (APP_URL ve alt alan adları) gelen istekler kabul edilir.
        $middleware->trustHosts();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
