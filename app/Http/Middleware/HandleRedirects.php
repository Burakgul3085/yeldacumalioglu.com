<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panelden tanımlanan 301/302 yönlendirmeleri uygular. */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('yonetim*', 'livewire*', 'build/*', 'storage/*')) {
            $path = '/'.ltrim($request->path(), '/');
            $map = rescue(fn () => Redirect::map(), [], false);

            if (isset($map[$path])) {
                Redirect::whereKey($map[$path]['id'])->increment('hits');

                return redirect()->to($map[$path]['to_url'], (int) $map[$path]['status_code']);
            }
        }

        return $next($request);
    }
}
