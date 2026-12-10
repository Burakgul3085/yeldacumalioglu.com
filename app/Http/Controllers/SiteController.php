<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\Page;
use App\Models\Post;
use App\Models\PressItem;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TimelineEntry;
use App\Support\Seo;
use App\Support\SiteSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function __construct(protected Seo $seo) {}

    public function home()
    {
        $page = Page::home();
        if ($page) {
            $this->seo->set(null, null, null, $page->seo);
        }
        $this->seo->schema([
            '@type' => 'Person',
            'name' => setting('general.site_name', 'Yelda Cumalıoğlu'),
            'jobTitle' => tr(setting('general.tagline')),
            'url' => url('/'),
            'image' => storage_url(setting('media.portrait')),
            'sameAs' => collect(setting('social.accounts', []))->pluck('url')->filter()->values()->all(),
            'worksFor' => ['@type' => 'Organization', 'name' => 'Destek Medya Grubu'],
        ]);

        return view('pages.home', ['page' => $page, 'blocks' => $page?->visibleBlocks() ?? []]);
    }

    public function page(Page $page)
    {
        abort_unless($page->is_published && (! $page->published_at || $page->published_at->isPast()) || auth()->check(), 404);
        if ($page->template === 'home') {
            return redirect()->to(lroute('home'));
        }
        $this->seo->set($page->t('title'), null, null, $page->seo);

        return view('pages.page', ['page' => $page, 'blocks' => $page->visibleBlocks()]);
    }

    public function about()
    {
        $this->seo->set(__('site.about'), tr(setting('seo.description')));

        return view('pages.about', [
            'entries' => TimelineEntry::active()->with('media')->get(),
            'quotes' => Quote::active()->get(),
            // Kısaca künyesi: sayılar her zaman güncel
            'imprintCount' => Imprint::active()->count(),
            'ownCount' => Book::published()->where('is_own', true)->count(),
        ]);
    }

    public function imprints()
    {
        $this->seo->set(__('site.imprints'));

        return view('pages.imprints', [
            'imprints' => Imprint::active()->with('media')->withCount(['books' => fn ($q) => $q->published()])->get(),
        ]);
    }

    public function imprint(Imprint $imprint)
    {
        abort_unless($imprint->is_active, 404);
        $this->seo->set($imprint->name, $imprint->t('description'), $imprint->imageUrl('cover', 'large'), $imprint->seo);
        $this->seo->schema(['@type' => 'Organization', 'name' => $imprint->name, 'url' => $imprint->website, 'foundingDate' => $imprint->founded_year]);

        // ailenin sırası: numara, önceki / sonraki ev (döngüsel)
        $family = Imprint::active()->with('media')->get()->values();
        $pos = max(0, (int) $family->search(fn ($m) => $m->is($imprint)));
        $count = $family->count();

        // raf: en öndeki kitap vitrine çıkar; kalanlar sayfa başına 12 kitap (ızgara her sayfada eksiksiz dolar)
        $shelf = fn () => $imprint->books()->published()->with(['media', 'people'])
            ->orderByDesc('is_featured')->orderByDesc('published_on')->orderByDesc('books.id');
        $featured = $shelf()->first();
        $books = $shelf()->when($featured, fn ($q) => $q->whereKeyNot($featured->getKey()))
            ->paginate(12)->fragment('kitaplik');
        // kitap kartları yayınevini yeniden sorgulamasın
        $featured?->setRelation('imprint', $imprint);
        $books->getCollection()->each->setRelation('imprint', $imprint);
        // olmayan bir sayfa numarası boş raf göstermesin: son sayfaya gider
        if ($books->currentPage() > $books->lastPage()) {
            return redirect($books->url($books->lastPage()));
        }

        return view('pages.imprint', [
            'imprint' => $imprint,
            'featured' => $featured,
            'books' => $books,
            'total' => $books->total() + ($featured ? 1 : 0),
            'number' => $pos + 1,
            'prev' => $count > 1 ? $family[($pos - 1 + $count) % $count] : null,
            'next' => $count > 1 ? $family[($pos + 1) % $count] : null,
            'others' => $family->reject(fn ($m) => $m->is($imprint))->values(),
        ]);
    }

    public function book(Book $book)
    {
        abort_unless($book->is_published || auth()->check(), 404);
        $book->load(['media', 'people.media', 'imprint', 'tags']);
        $this->seo->set($book->title, $book->t('description'), $book->imageUrl('cover', 'large'), $book->seo);
        $this->seo->type = 'book';
        $this->seo->schema(array_filter([
            '@type' => 'Book',
            'name' => $book->title,
            'isbn' => $book->isbn,
            'numberOfPages' => $book->page_count,
            'datePublished' => $book->published_on?->toDateString(),
            'author' => $book->people->where('pivot.role', 'author')->map(fn ($p) => ['@type' => 'Person', 'name' => $p->name])->values()->all(),
            'publisher' => $book->imprint ? ['@type' => 'Organization', 'name' => $book->imprint->name] : null,
            'image' => $book->imageUrl('cover', 'large'),
        ]));

        // kardeş kitaplar: kendi kitaplarıysa yazarın bütün eserleri (yayın sırasıyla), değilse aynı yayınevi
        $siblings = match (true) {
            $book->is_own => Book::published()->where('is_own', true)->orderBy('published_on')->orderBy('id'),
            (bool) $book->imprint_id => Book::published()->where('imprint_id', $book->imprint_id)->orderByDesc('published_on')->orderBy('id'),
            default => null,
        };
        // önce yalnızca sıra (kimlikler) alınır; sayfada gösterilecek en çok 8 kitap tam yüklenir
        $ids = $siblings ? $siblings->pluck('id')->values() : collect();
        $pos = $ids->search($book->id);
        $count = $ids->count();
        $prevId = $nextId = null;
        if ($pos !== false && $count > 1) {
            $nextId = $ids[($pos + 1) % $count];
            $prevId = $count > 2 ? $ids[($pos - 1 + $count) % $count] : null;
        }
        $relatedIds = $ids->reject(fn ($id) => in_array($id, [$book->id, $prevId, $nextId]))->take(6)->values();
        $loaded = Book::query()->whereIn('id', $relatedIds->merge([$prevId, $nextId])->filter()->unique()->all())
            ->with(['media', 'people', 'imprint'])->get()->keyBy('id');
        $prev = $prevId ? $loaded->get($prevId) : null;
        $next = $nextId ? $loaded->get($nextId) : null;

        return view('pages.book', [
            'book' => $book,
            'number' => $book->is_own && $pos !== false ? $pos + 1 : null,
            'prev' => $prev,
            'next' => $next,
            'numbers' => $book->is_own ? $ids->mapWithKeys(fn ($id, $i) => [$id => $i + 1]) : collect(),
            // geçiş kartlarının kapsamadığı kitaplar rafta gösterilir
            'related' => $relatedIds->map(fn ($id) => $loaded->get($id))->filter()->values(),
        ]);
    }

    public function writings()
    {
        $this->seo->set(__('site.writings'), page_text('writings', 'lede'));

        return view('pages.writings', [
            'ownBooks' => Book::published()->where('is_own', true)->with(['media', 'imprint', 'people'])->orderBy('published_on')->get(),
            'posts' => Post::published()->with('media')->orderByDesc('published_at')->paginate(12),
        ]);
    }

    public function writing(Post $post)
    {
        abort_unless(($post->is_published && $post->published_at?->isPast()) || auth()->check(), 404);
        $this->seo->set($post->t('title'), $post->t('excerpt') ?: $post->t('body'), $post->imageUrl('cover', 'large'), $post->seo);
        $this->seo->type = 'article';
        $this->seo->schema([
            '@type' => 'Article',
            'headline' => $post->t('title'),
            'datePublished' => $post->published_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => setting('general.site_name', 'Yelda Cumalıoğlu')],
            'image' => $post->imageUrl('cover', 'large'),
        ]);

        return view('pages.writing', [
            'post' => $post->load('tags'),
            'prev' => Post::published()->where('published_at', '<', $post->published_at)->orderByDesc('published_at')->first(),
            'next' => Post::published()->where('published_at', '>', $post->published_at)->orderBy('published_at')->first(),
        ]);
    }

    public function press(Request $request)
    {
        $this->seo->set(__('site.press'), page_text('press', 'lede'));

        // tür süzgeci (?tur=interview): yalnızca sitede bulunan türler gösterilir
        $counts = PressItem::published()->selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type');
        $type = $counts->has((string) $request->query('tur')) ? (string) $request->query('tur') : null;

        $items = PressItem::published()->with('media')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('published_on')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        // manşet: süzgeçsiz ilk sayfada öne çıkarılan (yoksa en yeni) haber; süzgeçte hepsi arşivde listelenir
        $lead = ! $type && $items->onFirstPage() ? ($items->getCollection()->firstWhere('is_featured', true) ?? $items->first()) : null;

        $all = PressItem::published()->orderByDesc('published_on')->get(['outlet', 'published_on']);

        return view('pages.press', [
            'items' => $items,
            'lead' => $lead,
            'rest' => $items->getCollection()->reject(fn ($p) => $lead && $p->is($lead))->values(),
            'type' => $type,
            'counts' => $counts,
            'outlets' => $all->pluck('outlet')->filter()->unique()->values(),
            'years' => $all->pluck('published_on')->filter()->map->year,
        ]);
    }

    public function events()
    {
        $this->seo->set(__('site.events'), page_text('events', 'lede'));

        $upcoming = Event::published()->upcoming()->get();
        $past = Event::published()->past()->with('media')->paginate(12);
        // hero takvimi: sıradaki etkinliğin ayı, yoksa bu ay; o ayın bütün etkinlikleri işaretlenir
        $month = ($upcoming->first()?->starts_at ?? now())->copy()->startOfMonth();
        $marks = Event::published()->whereBetween('starts_at', [$month, $month->copy()->endOfMonth()])->get()
            ->mapWithKeys(fn ($e) => [$e->starts_at->day => $e->t('title')])->all();

        return view('pages.events', [
            'upcoming' => $upcoming,
            'past' => $past,
            'month' => $month,
            'marks' => $marks,
            'cities' => Event::published()->whereNotNull('city')->where('city', '!=', '')->distinct()->count('city'),
            'since' => Event::published()->min('starts_at'),
        ]);
    }

    public function event(Event $event)
    {
        abort_unless($event->is_published || auth()->check(), 404);
        $this->seo->set($event->t('title'), $event->t('description'), $event->imageUrl('gallery', 'large'));
        $this->seo->schema(array_filter([
            '@type' => 'Event',
            'name' => $event->t('title'),
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'location' => $event->venue ? ['@type' => 'Place', 'name' => $event->venue, 'address' => $event->city] : null,
        ]));

        $prev = Event::published()->where('starts_at', '<', $event->starts_at)->orderByDesc('starts_at')->first();
        $next = Event::published()->where('starts_at', '>', $event->starts_at)->orderBy('starts_at')->first();

        return view('pages.event', ['event' => $event->load('media'), 'prev' => $prev, 'next' => $next]);
    }

    /** Hazır hukuki metinlerin yürürlük tarihi (metin değiştikçe güncellenir) */
    protected const LEGAL_EFFECTIVE = '2026-12-08';

    /** Kurulumda gelen yer tutucu metinler: bunlar varken sitedeki hazır metin gösterilir */
    protected const LEGAL_PLACEHOLDERS = [
        'KVKK aydınlatma metni yönetim panelinden eklenecektir.',
        'The privacy notice will be added from the admin panel.',
        'Bu site yalnızca zorunlu çerezleri kullanır. Ziyaret istatistikleri yalnızca onayınızla etkinleşir.',
        'This site uses essential cookies only. Visit statistics are enabled only with your consent.',
    ];

    public function legal(string $type)
    {
        $title = $type === 'privacy' ? __('site.privacy') : __('site.cookie_policy');
        $this->seo->set($title, __("site.legal_ui.lede.{$type}"));

        $locale = app()->getLocale();
        $contact = setting('contact', []);
        $vars = [
            'controller' => $contact['agent'] ?? setting('general.site_name', 'Yelda Cumalıoğlu'),
            'email' => $contact['email'] ?? null,
            'phone' => $contact['phone'] ?? null,
            'address' => tr($contact['address'] ?? null),
            'host' => parse_url(url('/'), PHP_URL_HOST) ?: url('/'),
            'privacyUrl' => lroute('privacy'),
            'cookiesUrl' => lroute('cookies'),
            'sessionCookie' => config('session.cookie'),
        ];

        // yönetim panelinde gerçek bir metin girildiyse o, yoksa sitedeki hazır metin
        $custom = trim((string) tr(setting("legal.{$type}")));
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($custom)));
        $useCustom = $plain !== '' && ! in_array($plain, self::LEGAL_PLACEHOLDERS, true);
        $body = $useCustom ? (string) safe_html($custom) : view('legal.'.$type.'-'.(view()->exists("legal.{$type}-{$locale}") ? $locale : 'tr'), $vars)->render();

        // içindekiler: her ana başlık (h2) bir madde; kimliği olmayanlara kimlik verilir
        $toc = [];
        $body = preg_replace_callback('~<h2([^>]*)>(.*?)</h2>~su', function ($m) use (&$toc) {
            $text = trim(strip_tags($m[2]));
            if (preg_match('~\bid="([^"]+)"~', $m[1], $id)) {
                $slug = $id[1];
                $attrs = $m[1];
            } else {
                $slug = Str::slug($text) ?: 'madde-'.(count($toc) + 1);
                $attrs = $m[1].' id="'.$slug.'"';
            }
            $toc[] = ['id' => $slug, 'title' => $text];

            return '<h2'.$attrs.'><span class="lg-no" aria-hidden="true">'.(count($toc)).'</span>'.$m[2].'</h2>';
        }, $body);

        $words = str_word_count(strip_tags($body), 0, 'çğıöşüÇĞİÖŞÜâîû’\'');

        return view('pages.legal', [
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'toc' => $toc,
            'minutes' => max(1, (int) round($words / 200)),
            'effective' => Carbon::parse($useCustom ? (Setting::where('key', 'legal')->value('updated_at') ?? self::LEGAL_EFFECTIVE) : self::LEGAL_EFFECTIVE),
            'controller' => $vars['controller'],
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->string('q'));
        $this->seo->set(__('site.search'));
        $this->seo->noindex = true;

        $result = mb_strlen($q) >= 2 ? SiteSearch::search($q, 60) : null;
        // bir sayfanın adı yazıldıysa (ör. "iletişim", "arşiv") doğrudan o sayfa açılır
        if ($result && $result['exact'] && ! $request->boolean('all')) {
            return redirect($result['exact']);
        }

        return view('pages.search', ['q' => $q, 'result' => $result, 'pages' => SiteSearch::pages()]);
    }

    /** Arama katmanı için canlı öneriler (JSON) */
    public function suggest(Request $request)
    {
        $q = mb_substr(trim((string) $request->string('q')), 0, 80);
        $r = SiteSearch::search($q, 5);
        $groups = collect($r['groups'])->map(fn ($g, $key) => [
            'key' => $key,
            'label' => $g['label'],
            'count' => $g['count'],
            'items' => $g['items'],
        ])->values();

        return response()->json([
            'q' => $q,
            'total' => $r['total'],
            'exact' => $r['exact'],
            'groups' => $groups,
            'all' => lroute('search', ['q' => $q, 'all' => 1]),
        ])->header('Cache-Control', 'private, max-age=60');
    }
}
