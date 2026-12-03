<?php

namespace App\Providers;

use App\Listeners\ProcessArchiveMedia;
use App\Models\MenuItem;
use App\Support\Seo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(4)->by($request->ip()));

        Event::listen(MediaHasBeenAddedEvent::class, ProcessArchiveMedia::class);

        View::composer('layouts.site', function ($view) {
            $view->with([
                'headerMenu' => rescue(fn () => MenuItem::tree('header'), collect(), false),
                'footerMenu' => rescue(fn () => MenuItem::tree('footer'), collect(), false),
                'footerImprints' => rescue(fn () => \App\Models\Imprint::active()->get(['id', 'name', 'slug', 'color']), collect(), false),
            ]);
        });
    }
}
