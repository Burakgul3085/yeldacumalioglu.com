<?php

namespace App\Http\Controllers;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Support\Locale;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), function () {
            $locales = setting('general.en_enabled', true) ? Locale::codes() : [Locale::DEFAULT];
            $urls = [];
            $add = function (string $route, $param = null, $lastmod = null) use (&$urls, $locales) {
                foreach ($locales as $l) {
                    $urls[] = ['loc' => route("{$l}.{$route}", $param ?? []), 'lastmod' => $lastmod?->toAtomString()];
                }
            };

            foreach (['home', 'about', 'imprints.index', 'books.index', 'writings.index', 'archive.index', 'press.index', 'events.index', 'people.index', 'contact'] as $r) {
                $add($r);
            }
            Page::published()->where('template', '!=', 'home')->get()->each(fn ($p) => $add('page', $p->slug, $p->updated_at));
            Imprint::active()->get()->each(fn ($m) => $add('imprints.show', $m->slug, $m->updated_at));
            Book::published()->get(['slug', 'updated_at'])->each(fn ($m) => $add('books.show', $m->slug, $m->updated_at));
            Post::published()->get(['slug', 'updated_at'])->each(fn ($m) => $add('writings.show', $m->slug, $m->updated_at));
            ArchiveCollection::public()->get(['slug', 'updated_at'])->each(fn ($m) => $add('archive.collection', $m->slug, $m->updated_at));
            ArchiveItem::onSite()->get(['archive_items.slug', 'archive_items.updated_at'])->each(fn ($m) => $add('archive.show', $m->slug, $m->updated_at));
            Event::published()->get(['slug', 'updated_at'])->each(fn ($m) => $add('events.show', $m->slug, $m->updated_at));
            Person::active()->get(['slug', 'updated_at'])->each(fn ($m) => $add('people.show', $m->slug, $m->updated_at));

            return view('sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = setting('seo.indexable', true) && app()->isProduction()
            ? ['User-agent: *', 'Disallow: /yonetim', 'Disallow: /_arsiv/', 'Disallow: /ara', 'Disallow: /en/search', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
