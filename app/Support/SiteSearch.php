<?php

namespace App\Support;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PressItem;
use App\Models\TimelineEntry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sitenin tek arama motoru: üst menüdeki arama katmanı (canlı öneriler) ve arama sayfası bunu kullanır.
 *
 * - Sayfalar adlarıyla ve eş anlamlılarıyla bulunur ("iletişim", "mail", "hakkında" …).
 * - İçerik (kitap, yayınevi, yazı, arşiv, albüm, etkinlik, basın, yazar, hikâye bölümleri) başlıkta,
 *   alt bilgide ve metinde aranır.
 * - Eşleştirme Türkçe harf ve büyük/küçük harf duyarsızdır: "isik" → "Işık", "SOYLESI" → "söyleşi".
 * - Dizin her dil için önbelleğe alınır; içerik değiştiğinde (updated_at / kayıt sayısı) kendiliğinden yenilenir.
 */
class SiteSearch
{
    /** Sonuç grupları, gösterim sırasıyla */
    public const GROUPS = ['pages', 'story', 'books', 'imprints', 'posts', 'archive', 'albums', 'events', 'press', 'people'];

    /** Sabit sayfalar: rota → [tr ve en eş anlamlılar] */
    protected const PAGES = [
        'about' => 'hikaye hakkinda hakkimda biyografi ozgecmis yelda cumalioglu kimdir story about biography bio',
        'imprints.index' => 'yayinevleri yayinevi yayincilik markalar destek medya grubu imprints publishers publishing',
        'books.index' => 'kitaplar kitap katalog yayinlar books catalogue catalog titles',
        'writings.index' => 'kalemimden yazilar yazi makale kose deneme blog writings essays articles',
        'archive.index' => 'arsiv album albumler fotograf fotograflar galeri hatira archive album albums photos gallery',
        'press.index' => 'basinda basin roportaj haber haberler medya gazete dergi televizyon press media interview news',
        'events.index' => 'etkinlikler etkinlik ajanda soylesi soylesiler imza gunu fuar takvim odul events agenda talks signing fair',
        'people.index' => 'yazarlar yazar kalemler authors writers',
        'contact.index' => 'iletisim mail eposta e-posta telefon adres ulas mesaj davet contact email phone address message',
        'home' => 'ana sayfa anasayfa giris baslangic home start',
        'privacy' => 'kvkk gizlilik kisisel veri aydinlatma privacy personal data',
        'cookies' => 'cerez cerezler cerez politikasi cookie cookies',
    ];

    /** Sayfa adlarının sitedeki çeviri anahtarları */
    protected const PAGE_LABELS = [
        'about' => 'about', 'imprints.index' => 'imprints', 'books.index' => 'books', 'writings.index' => 'writings',
        'archive.index' => 'archive', 'press.index' => 'press', 'events.index' => 'events', 'people.index' => 'people',
        'contact.index' => 'contact', 'home' => 'home', 'privacy' => 'privacy', 'cookies' => 'cookies',
    ];

    /* ------------------------------------------------------------------ Türkçe katlama */

    protected const FOLD = [
        'İ' => 'i', 'I' => 'ı', 'Ç' => 'ç', 'Ğ' => 'ğ', 'Ö' => 'ö', 'Ş' => 'ş', 'Ü' => 'ü', 'Â' => 'â', 'Î' => 'î', 'Û' => 'û',
    ];

    protected const PLAIN = [
        'ı' => 'i', 'ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u',
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ñ' => 'n', 'ß' => 's', '’' => "'",
    ];

    /** Karakter karakter katlar (uzunluk korunur; vurgulama konumları özgün metinle örtüşür) */
    public static function fold(string $s): string
    {
        $s = strtr($s, self::FOLD);
        $s = mb_strtolower($s, 'UTF-8');

        return strtr($s, self::PLAIN);
    }

    /* ------------------------------------------------------------------ dizin */

    /** Bir dilin arama dizini: [grup, başlık, alt, metin, url, görsel, anahtar sözcük] */
    protected static function index(): array
    {
        $locale = app()->getLocale();
        $stamp = collect([Book::class, Imprint::class, Post::class, ArchiveItem::class, ArchiveCollection::class, Event::class, PressItem::class, Person::class, TimelineEntry::class, Page::class])
            ->map(fn ($m) => $m::query()->count().'.'.$m::query()->max('updated_at'))->join('|');
        $key = 'site-search.'.$locale.'.'.md5($stamp);

        return once(fn () => Cache::remember($key, now()->addHours(6), fn () => static::build()));
    }

    protected static function build(): array
    {
        $rows = [];
        $add = function (string $group, ?string $title, ?string $sub, ?string $text, string $url, ?string $img = null, string $keys = '', string $kind = '', string $names = '') use (&$rows) {
            $title = trim((string) $title);
            if ($title === '') {
                return;
            }
            $text = Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text)))), 6000, '');
            $rows[] = ['g' => $group, 't' => $title, 's' => trim((string) $sub), 'x' => $text, 'u' => $url, 'i' => $img, 'k' => $keys, 'kind' => $kind, 'n' => $names];
        };

        // sayfalar
        foreach (static::pages() as $p) {
            $add('pages', $p['title'], $p['sub'], '', $p['url'], null, $p['keys'], '', $p['names']);
        }
        foreach (Page::published()->where('template', '!=', 'home')->get() as $p) {
            $add('pages', $p->t('title'), null, '', lroute('page', $p->slug), null, '', '', collect($p->title ?? [])->map(fn ($t) => static::fold((string) $t))->join('|'));
        }

        // hikâye bölümleri (Hikâye sayfasındaki sırayla, #bolum-n çapasına)
        foreach (TimelineEntry::active()->get()->values() as $i => $e) {
            $add('story', $e->t('title'), $e->t('period'), $e->t('body').' '.$e->t('detail').' '.$e->t('quote'), lroute('about').'#bolum-'.($i + 1), $e->imageUrl('image', 'thumb'), '', __('site.about'));
        }

        foreach (Book::published()->with(['media', 'people', 'imprint'])->get() as $b) {
            $add('books', $b->title, collect([$b->authorNames(), $b->imprint?->name, $b->published_year ?? null])->filter()->join(' · '),
                $b->t('description').' '.$b->isbn, lroute('books.show', $b->slug), $b->imageUrl('cover', 'thumb'), (string) $b->isbn);
        }

        foreach (Imprint::active()->with('media')->get() as $m) {
            $add('imprints', $m->name, collect([$m->t('tagline'), $m->founded_year])->filter()->join(' · '),
                $m->t('description').' '.$m->t('story').' '.$m->editor, lroute('imprints.show', $m->slug), $m->imageUrl('logo', 'thumb'), (string) $m->short_name);
        }

        foreach (Post::published()->get() as $p) {
            $add('posts', $p->t('title'), $p->published_at?->translatedFormat('j F Y'), $p->t('excerpt').' '.$p->t('body'), lroute('writings.show', $p->slug));
        }

        foreach (ArchiveItem::onSite()->with('media')->get() as $a) {
            $add('archive', $a->t('title'), collect([$a->typeLabel(), $a->dateLabel(), $a->location])->filter()->join(' · '),
                $a->t('description').' '.$a->extracted_text, lroute('archive.show', $a->slug), $a->isImage() ? $a->previewUrl('thumb') : null, (string) $a->location);
        }

        foreach (ArchiveCollection::public()->get() as $c) {
            $add('albums', $c->t('title'), __('site.archive'), $c->t('description'), $c->url(), $c->coverUrl('thumb'));
        }

        foreach (Event::published()->with('media')->orderByDesc('starts_at')->get() as $e) {
            $add('events', $e->t('title'), collect([$e->starts_at->translatedFormat('j F Y'), $e->typeLabel(), $e->city])->filter()->join(' · '),
                $e->t('description').' '.$e->venue, lroute('events.show', $e->slug), $e->imageUrl('gallery', 'thumb'), $e->typeLabel().' '.$e->city.' '.$e->starts_at->format('Y'));
        }

        foreach (PressItem::published()->orderByDesc('published_on')->get() as $p) {
            $add('press', $p->t('title'), collect([$p->outlet, $p->typeLabel(), $p->published_on?->format('Y')])->filter()->join(' · '),
                $p->t('excerpt').' '.$p->t('quote').' '.$p->author, $p->url ?: lroute('press.index'), null, (string) $p->outlet);
        }

        foreach (Person::active()->with('media')->get() as $p) {
            $add('people', $p->name, __('site.people'), $p->t('bio'), lroute('people.show', $p->slug), $p->imageUrl('photo', 'thumb'));
        }

        return $rows;
    }

    /** Sabit sayfa listesi (arama katmanının "Sayfalar" kısayolları da bundan gelir) */
    public static function pages(): array
    {
        $hideArchive = ! ArchiveCollection::hasPublicContent();
        $out = [];
        foreach (self::PAGES as $route => $keys) {
            if ($route === 'archive.index' && $hideArchive) {
                continue;
            }
            $name = $route === 'contact.index' ? 'contact' : $route;
            $url = rescue(fn () => lroute($name), null, false);
            if (! $url) {
                continue;
            }
            $label = __('site.'.self::PAGE_LABELS[$route]);
            $out[] = [
                'route' => $route,
                'title' => str_starts_with($label, 'site.') ? Str::headline($route) : $label,
                'sub' => __('site.search_ui.page_hint.'.self::PAGE_LABELS[$route]),
                'url' => $url,
                'keys' => $keys,
                // tam adı yazılınca arama sayfası doğrudan bu sayfayı açar (iki dilde)
                'names' => collect(['tr', 'en'])->map(fn ($l) => static::fold(__('site.'.self::PAGE_LABELS[$route], [], $l)))->join('|'),
            ];
        }

        return $out;
    }

    /* ------------------------------------------------------------------ arama */

    /**
     * @return array{q: string, total: int, groups: array<string, array{label: string, count: int, items: array}>, exact: ?string}
     */
    public static function search(string $q, int $perGroup = 6): array
    {
        $q = trim(preg_replace('/\s+/u', ' ', $q));
        $fq = static::fold($q);
        $terms = array_values(array_filter(explode(' ', $fq), fn ($t) => mb_strlen($t) >= 2 || is_numeric($t)));
        $res = ['q' => $q, 'total' => 0, 'groups' => [], 'exact' => null];
        if (mb_strlen($fq) < 2 || ! $terms) {
            return $res;
        }

        $hits = [];
        foreach (static::index() as $row) {
            $ft = static::fold($row['t']);
            $fs = static::fold($row['s']);
            $fk = $row['k'];
            $fx = static::fold($row['x']);
            $score = 0;
            foreach ($terms as $term) {
                $s = match (true) {
                    $ft === $fq => 200,
                    str_starts_with($ft, $term) => 120,
                    (bool) preg_match('/(^|[\s\-\'"“(.,])'.preg_quote($term, '/').'/u', $ft) => 95,
                    str_contains($ft, $term) => 70,
                    (bool) preg_match('/(^|\s)'.preg_quote($term, '/').'/u', static::fold($fk)) => 65,
                    str_contains($fs, $term) => 45,
                    str_contains(static::fold($fk), $term) => 40,
                    str_contains($fx, $term) => 20,
                    default => 0,
                };
                if ($s === 0) {
                    continue 2; // her sözcük bir yerde geçmeli
                }
                $score += $s;
            }
            if ($row['g'] === 'pages') {
                $score += 15;
                if ($ft === $fq || in_array($fq, explode('|', $row['n'] ?? ''), true)) {
                    $res['exact'] ??= $row['u'];
                }
            }
            // başlıkta değil de metinde bulunduysa, metinden ilgili bir parça gösterilir
            $snippet = null;
            if (! str_contains($ft, $terms[0]) && ! str_contains($fs, $terms[0]) && ($pos = mb_strpos($fx, $terms[0])) !== false) {
                $start = max(0, $pos - 60);
                $snippet = ($start > 0 ? '…' : '').trim(mb_substr($row['x'], $start, 170)).(mb_strlen($row['x']) > $start + 170 ? '…' : '');
            }
            $hits[$row['g']][] = ['score' => $score, 'title' => $row['t'], 'sub' => $row['s'], 'snippet' => $snippet, 'url' => $row['u'], 'img' => $row['i'], 'kind' => $row['kind']];
        }

        foreach (self::GROUPS as $g) {
            if (empty($hits[$g])) {
                continue;
            }
            $items = collect($hits[$g])->sortByDesc('score')->values();
            $res['groups'][$g] = [
                'label' => __('site.search_ui.groups.'.$g),
                'count' => $items->count(),
                'top' => $items->first()['score'],
                'items' => $items->take($perGroup)->map(fn ($i) => collect($i)->except('score')->all())->all(),
            ];
            $res['total'] += $items->count();
        }
        // en güçlü eşleşmeyi içeren grup öne gelir (sayfalar eşitlikte önde)
        uasort($res['groups'], fn ($a, $b) => $b['top'] <=> $a['top']);

        return $res;
    }

    /** Başlık ya da metinde aranan sözcükleri <mark> ile işaretler (Türkçe harf duyarsız) */
    public static function highlight(?string $text, string $q): string
    {
        $text = (string) $text;
        $terms = array_values(array_filter(explode(' ', static::fold(trim($q))), fn ($t) => mb_strlen($t) >= 2));
        if ($text === '' || ! $terms) {
            return e($text);
        }
        $ft = static::fold($text);
        $marks = array_fill(0, mb_strlen($text), false);
        foreach ($terms as $t) {
            $off = 0;
            while (($p = mb_strpos($ft, $t, $off)) !== false) {
                for ($i = $p; $i < $p + mb_strlen($t); $i++) {
                    if (isset($marks[$i])) {
                        $marks[$i] = true;
                    }
                }
                $off = $p + 1;
            }
        }
        $out = '';
        $open = false;
        foreach (mb_str_split($text) as $i => $ch) {
            $m = $marks[$i] ?? false;
            if ($m && ! $open) {
                $out .= '<mark>';
                $open = true;
            } elseif (! $m && $open) {
                $out .= '</mark>';
                $open = false;
            }
            $out .= e($ch);
        }

        return $out.($open ? '</mark>' : '');
    }
}
