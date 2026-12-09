<?php

namespace App\Filament\Support;

use App\Filament\Pages\Sections\AboutSection;
use App\Filament\Pages\Sections\ArchiveSection;
use App\Filament\Pages\Sections\ContactSection;
use App\Filament\Pages\Sections\EventsSection;
use App\Filament\Pages\Sections\ImprintsSection;
use App\Filament\Pages\Sections\PressSection;
use App\Filament\Pages\Sections\WritingsSection;
use App\Filament\Resources\ArchiveCollections\ArchiveCollectionResource;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Imprints\ImprintResource;
use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\PressItems\PressItemResource;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Resources\TimelineEntries\TimelineEntryResource;
use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\MenuItem;
use App\Models\Message;
use App\Models\Page;
use App\Models\Post;
use App\Models\PressItem;
use App\Models\Quote;
use App\Models\Subscriber;
use App\Models\TimelineEntry;

/**
 * Sitenin her bölümü panelde nereden yönetilir: panel ana sayfasındaki "İçindekiler"
 * kartları ve liste sayfalarındaki yol gösterici cümleler buradan beslenir.
 *
 * Kartların sırası ve numaraları sitenin içindekilerinden (MenuItem::toc) gelir;
 * menüde olmayan bölümler numarasız olarak sona eklenir. Kullanıcının açamayacağı
 * bağlantılar gösterilmez, hiç bağlantısı kalmayan kart çıkarılır.
 */
final class SiteMap
{
    /**
     * Panel ana sayfasındaki kartlar.
     *
     * @return list<array{key: string, number: ?string, title: string, hint: string, meta: string, site: ?string, links: list<array{label: string, url: string, icon: string, badge: ?string}>}>
     */
    public static function cards(): array
    {
        $cards = [];
        $seen = [];

        if ($home = self::section('home')) {
            $cards[] = $home + ['number' => null];
            $seen['home'] = true;
        }

        foreach (MenuItem::toc() as $i => $item) {
            $section = match ($item->link_type) {
                'route' => $item->route_name ? self::section($item->route_name) : null,
                'page' => $item->page ? self::pageSection($item->page) : null,
                default => null,
            };
            if (! $section) {
                continue;
            }
            // menüdeki ad sitede görünen addır; kart da onu kullanır
            $section['title'] = $item->t('label') ?: $section['title'];
            $cards[] = $section + ['number' => MenuItem::ROMANS[$i] ?? (string) ($i + 1)];
            $seen[$section['key']] = true;
        }

        // menüde olmayan bölümler de yönetilebilir kalır (ör. arşivde henüz yayında albüm yokken)
        foreach (array_keys(self::ROUTE_TITLES) as $route) {
            if (! isset($seen[$route]) && ($section = self::section($route))) {
                $section['hint'] .= ' Bu bölüm şu an sitenin menüsünde yok.';
                $cards[] = $section + ['number' => null];
            }
        }

        return $cards;
    }

    /**
     * Bir liste sayfasının üstündeki yol gösterici cümle ve "Sitede gör" adresi.
     *
     * @return array{text: string, url: ?string}|null
     */
    public static function guide(string $resource): ?array
    {
        if (! isset(self::GUIDES[$resource])) {
            return null;
        }
        [$text, $route, $anchor] = self::GUIDES[$resource] + [2 => null];
        $url = rescue(fn () => lroute($route), null, false);

        return ['text' => $text, 'url' => $url ? $url.($anchor ? "#{$anchor}" : '') : null];
    }

    private const ROUTE_TITLES = [
        'about' => 'Portre',
        'imprints.index' => 'Yayınevleri',
        'writings.index' => 'Kalemimden',
        'archive.index' => 'Arşiv',
        'press.index' => 'Basında',
        'events.index' => 'Etkinlikler',
        'contact' => 'İletişim',
    ];

    /** Kaynak => [sitede nerede göründüğü, hangi site sayfasına gittiği, (isteğe bağlı) sayfa içi bölüm] */
    private const GUIDES = [
        TimelineEntryResource::class => ['Portre sayfasındaki zaman tünelinin dönemleri. Sıraları sürükleyerek değiştirebilirsiniz.', 'about'],
        QuoteResource::class => ['Portre sayfasında ve ana sayfadaki söz bölümünde dönen sözler.', 'about'],
        ImprintResource::class => ['Yayınevleri sayfası ve ana sayfadaki raf. Her yayınevinin kendi sayfası da buradan düzenlenir.', 'imprints.index'],
        BookResource::class => ['Kitaplar yayınevlerinin sayfalarında görünür; "kendi kitabı" işaretlileri Kalemimden’de de yer alır.', 'imprints.index'],
        PersonResource::class => ['Kitap künyelerindeki yazar, çevirmen, çizer ve editörler. Ayrı bir kişi sayfası yoktur.', 'imprints.index'],
        PostResource::class => ['Kalemimden sayfasındaki yazılar; yayında olanlar sitede görünür.', 'writings.index'],
        ArchiveCollectionResource::class => ['Arşiv sayfasındaki albümler ve ana sayfadaki "Zamanın tanıkları" kitabı. Fotoğraflar albümün içinden yüklenir.', 'archive.index'],
        PressItemResource::class => ['Basında sayfasındaki haber, röportaj ve yayınlar.', 'press.index'],
        EventResource::class => ['Etkinlikler sayfası; yaklaşan etkinlikler ana sayfada da duyurulur.', 'events.index'],
        MessageResource::class => ['İletişim sayfasındaki formdan gelen mesajlar.', 'contact'],
        SubscriberResource::class => ['Alt bilgideki bülten formundan kayıt olanlar. E-postasındaki bağlantıyla onaylayanlar aktif olur.', 'home', 'bulten'],
        NewsletterResource::class => ['Abonelere giden toplu e-postalar: yazın, kendinize deneme gönderin, sonra herkese ya da seçtiklerinize gönderin.', 'home', 'bulten'],
        PageResource::class => ['Ana sayfanın blokları ve menüye eklenebilen ek sayfalar.', 'home'],
    ];

    private static function section(string $route): ?array
    {
        $links = match ($route) {
            'home' => ($home = Page::homePage()) ? [
                self::link('Blokları düzenle', fn () => PageResource::getUrl('edit', ['record' => $home]), 'heroicon-o-squares-2x2', PageResource::class),
            ] : [],
            'about' => [
                self::link('Portre sayfası', fn () => AboutSection::getUrl(), 'heroicon-o-document-text', AboutSection::class),
                self::link('Zaman tüneli', fn () => TimelineEntryResource::getUrl(), 'heroicon-o-clock', TimelineEntryResource::class),
                self::link('Sözler', fn () => QuoteResource::getUrl(), 'heroicon-o-chat-bubble-bottom-center-text', QuoteResource::class),
            ],
            'imprints.index' => [
                self::link('Yayınevleri sayfası', fn () => ImprintsSection::getUrl(), 'heroicon-o-document-text', ImprintsSection::class),
                self::link('Yayınevleri', fn () => ImprintResource::getUrl(), 'heroicon-o-building-library', ImprintResource::class),
                self::link('Kitaplar', fn () => BookResource::getUrl(), 'heroicon-o-book-open', BookResource::class),
            ],
            'writings.index' => [
                self::link('Kalemimden sayfası', fn () => WritingsSection::getUrl(), 'heroicon-o-document-text', WritingsSection::class),
                self::link('Yazılar', fn () => PostResource::getUrl(), 'heroicon-o-pencil-square', PostResource::class),
                self::link('Kendi kitapları', fn () => BookResource::ownBooksUrl(), 'heroicon-o-bookmark', BookResource::class),
            ],
            'archive.index' => [
                self::link('Arşiv sayfası', fn () => ArchiveSection::getUrl(), 'heroicon-o-document-text', ArchiveSection::class),
                self::link('Albümler', fn () => ArchiveCollectionResource::getUrl(), 'heroicon-o-photo', ArchiveCollectionResource::class),
            ],
            'press.index' => [
                self::link('Basında sayfası', fn () => PressSection::getUrl(), 'heroicon-o-document-text', PressSection::class),
                self::link('Basın kayıtları', fn () => PressItemResource::getUrl(), 'heroicon-o-newspaper', PressItemResource::class),
            ],
            'events.index' => [
                self::link('Etkinlikler sayfası', fn () => EventsSection::getUrl(), 'heroicon-o-document-text', EventsSection::class),
                self::link('Etkinlikler', fn () => EventResource::getUrl(), 'heroicon-o-calendar-days', EventResource::class),
            ],
            'contact' => [
                self::link('İletişim sayfası', fn () => ContactSection::getUrl(), 'heroicon-o-document-text', ContactSection::class),
                self::link('Gelen mesajlar', fn () => MessageResource::getUrl(), 'heroicon-o-inbox', MessageResource::class,
                    ($n = Message::unread()->count()) ? "{$n} yeni" : null),
                self::link('Bülten aboneleri', fn () => SubscriberResource::getUrl(), 'heroicon-o-envelope-open', SubscriberResource::class),
                self::link('Bülten gönderimleri', fn () => NewsletterResource::getUrl(), 'heroicon-o-paper-airplane', NewsletterResource::class),
            ],
            default => [],
        };
        $links = array_values(array_filter($links));
        if (! $links) {
            return null;
        }

        [$hint, $meta] = match ($route) {
            'home' => ['Kapak, bölümler ve sıraları. Her blok sitede bir bölümdür; gizleyebilir, sürükleyip sıralayabilirsiniz.',
                count(Page::homePage()?->blocks ?? []).' blok'],
            'about' => ['Sayfanın metinleri, fotoğrafı ve ana sayfadaki bölümleri “Portre sayfası”ndan; dönemler ve sözler kendi listelerinden gelir.',
                TimelineEntry::active()->count().' dönem · '.Quote::active()->count().' söz'],
            'imprints.index' => ['Yayınevleri ve kitapları. Kitabın yazar ve çevirmenleri kitabın kendi formundan eklenir.',
                Imprint::active()->count().' yayınevi · '.Book::count().' kitap'],
            'writings.index' => ['Yazılar ile “kendi kitabı” işaretli kitaplar bu sayfada birlikte görünür.',
                Post::published()->count().' yazı yayında · '.Book::where('is_own', true)->count().' kendi kitabı'],
            'archive.index' => ['Albümler ve içlerindeki fotoğraflar. Ana sayfadaki “Zamanın tanıkları” kitabı da buradan beslenir.',
                ArchiveCollection::count().' albüm · '.ArchiveItem::count().' öğe'],
            'press.index' => ['Haberler, röportajlar ve yayınlar; öne çıkan kayıt sayfanın başında büyük görünür.',
                PressItem::count().' kayıt'],
            'events.index' => ['Yaklaşan etkinlikler sayfanın başında ve ana sayfada duyurulur; tarihi geçenler “geçmiş etkinlikler” altında kalır.',
                Event::upcoming()->count().' yaklaşan · '.Event::count().' toplam'],
            'contact' => ['Formdan gelen mesajlar, sayfadaki adres–telefon–e-posta ve bülten aboneleri.',
                Message::count().' mesaj · '.Subscriber::active()->count().' abone'],
            default => ['', ''],
        };

        return [
            'key' => $route,
            'title' => $route === 'home' ? 'Ana sayfa' : (self::ROUTE_TITLES[$route] ?? $route),
            'hint' => $hint,
            'meta' => $meta,
            'site' => rescue(fn () => lroute($route), null, false),
            'links' => $links,
        ];
    }

    /** Menüye bağlanmış ek sayfa (Sayfalar'dan oluşturulan). */
    private static function pageSection(Page $page): ?array
    {
        $link = self::link('Sayfayı düzenle', fn () => PageResource::getUrl('edit', ['record' => $page]), 'heroicon-o-document-text', PageResource::class);
        if (! $link) {
            return null;
        }

        return [
            'key' => 'page:'.$page->getKey(),
            'title' => (string) $page->t('title'),
            'hint' => 'Sayfalar’dan oluşturulmuş ek sayfa; içeriği bloklardan oluşur.',
            'meta' => count($page->blocks ?? []).' blok'.($page->is_published ? '' : ' · yayında değil'),
            'site' => $page->is_published ? rescue(fn () => lroute('page', $page->slug), null, false) : null,
            'links' => [$link],
        ];
    }

    /** Kullanıcı hedef ekranı açamıyorsa bağlantı hiç gösterilmez. */
    private static function link(string $label, \Closure $url, string $icon, string $target, ?string $badge = null): ?array
    {
        if (! $target::canAccess()) {
            return null;
        }

        return ['label' => $label, 'url' => $url(), 'icon' => $icon, 'badge' => $badge];
    }
}
