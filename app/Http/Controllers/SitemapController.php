<?php

namespace App\Http\Controllers;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\Page;
use App\Models\Post;
use App\Models\PressItem;
use App\Models\Setting;
use App\Support\Locale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * sitemap.xml ve robots.txt (ikisi de panel ayarlarına göre üretilir; public/ altında sabit dosya olmamalı,
 * yoksa sunucu onu verir ve bu kurallar hiç çalışmaz).
 *
 * Site haritası: ziyaretçinin görebildiği her sayfa, Türkçe ve (açıksa) İngilizce karşılığıyla
 * (hreflang), son değişiklik tarihi ve sayfadaki görseller. İçerik değişince önbellek silinir
 * (bkz. AppServiceProvider), gece de yenilenir.
 */
class SitemapController extends Controller
{
    public const CACHE_KEY = 'sitemap.xml';

    /** İçeriği site haritasını değiştiren modeller: kaydedilince / silinince önbellek silinir */
    public const MODELS = [Page::class, Imprint::class, Book::class, Post::class, ArchiveCollection::class, ArchiveItem::class, Event::class, PressItem::class, Setting::class];

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function __invoke()
    {
        $xml = Cache::remember(self::CACHE_KEY, now()->addHours(6), fn () => view('sitemap', [
            'entries' => $this->entries(),
            'locales' => setting('general.en_enabled', true) ? Locale::codes() : [Locale::DEFAULT],
        ])->render());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @return array<int, array{route: string, param: mixed, lastmod: ?string, images: array<int, string>}> */
    protected function entries(): array
    {
        $entries = [];
        $add = function (string $route, $param = null, $lastmod = null, array $images = []) use (&$entries) {
            $entries[] = [
                'route' => $route,
                'param' => $param,
                'lastmod' => $lastmod ? Carbon::parse($lastmod)->toAtomString() : null,
                'images' => array_values(array_unique(array_filter($images))),
            ];
        };
        $latest = fn ($query) => $query->max($query->getModel()->getTable().'.updated_at');

        // bölüm sayfaları (son değişiklik: bölümdeki en yeni içerik)
        $home = Page::query()->where('template', 'home')->first();
        $add('home', null, self::newest($home?->updated_at, $this->settingsChanged()));
        $add('about', null, $this->settingsChanged());
        $add('imprints.index', null, self::newest($latest(Imprint::active()), $latest(Book::published())));
        $add('writings.index', null, $latest(Post::published()));
        $add('archive.index', null, $latest(ArchiveItem::onSite()));
        $add('press.index', null, $latest(PressItem::published()));
        $add('events.index', null, $latest(Event::published()));
        $add('contact');
        $add('privacy');
        $add('cookies');

        Page::published()->where('template', '!=', 'home')->get()
            ->each(fn ($p) => $add('page', $p->slug, $p->updated_at));

        Imprint::active()->with('media')->get()
            ->each(fn ($m) => $add('imprints.show', $m->slug, $m->updated_at, [$m->imageUrl('cover', 'large'), $m->imageUrl('logo', 'large')]));

        Book::published()->with('media')->get()
            ->each(fn ($m) => $add('books.show', $m->slug, $m->updated_at, [$m->imageUrl('cover', 'large'), $m->imageUrl('back_cover', 'large')]));

        Post::published()->with('media')->get()
            ->each(fn ($m) => $add('writings.show', $m->slug, $m->updated_at, [$m->imageUrl('cover', 'large')]));

        ArchiveCollection::public()->get()
            ->each(fn ($m) => $add('archive.collection', $m->slug, $m->updated_at));

        ArchiveItem::onSite()->with('media')->get()
            ->each(fn ($m) => $add('archive.show', $m->slug, $m->updated_at, $m->isImage() ? [$m->previewUrl('large')] : []));

        Event::published()->with('media')->get()
            ->each(fn ($m) => $add('events.show', $m->slug, $m->updated_at, $m->getMedia('gallery')->take(10)
                ->map(fn ($media) => $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl())->all()));

        return $entries;
    }

    /** Verilen tarihlerin en yenisi (hiçbiri yoksa null) */
    public static function newest(...$dates): ?Carbon
    {
        return collect($dates)->filter()->map(fn ($d) => Carbon::parse($d))->sort()->last();
    }

    protected function settingsChanged(): ?string
    {
        $at = Setting::query()->max('updated_at');

        return $at ? Carbon::parse($at)->toAtomString() : null;
    }

    public function robots()
    {
        $base = rtrim(url('/'), '/');

        $lines = setting('seo.indexable', true) && app()->isProduction()
            ? [
                'User-agent: *',
                'Allow: /',
                // yönetim paneli ve teknik adresler
                'Disallow: /yonetim',
                'Disallow: /livewire',
                'Disallow: /_arsiv/',
                // site içi arama (sonsuz sayıda sonuç sayfası; sayfalar zaten noindex)
                'Disallow: /ara$',
                'Disallow: /ara?',
                'Disallow: /ara/',
                'Disallow: /en/search',
                // bülten onay / ayrılma bağlantıları (kişiye özel)
                'Disallow: /bulten/',
                'Disallow: /en/newsletter/',
                '',
                'Sitemap: '.$base.'/sitemap.xml',
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
