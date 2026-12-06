<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Event;
use App\Models\Imprint;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\PressItem;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\TimelineEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Araştırmadan derlenen başlangıç içeriği (docs/01-ARASTIRMA-VE-KURGU.md).
 * Yalnızca boş veritabanına yüklenir; sonrasında her şey yönetim panelinden düzenlenir.
 * Kaynaklarda çelişen / doğrulanmamış bilgiler bilerek eklenmemiştir.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Page::query()->exists()) {
            $this->command?->info('İçerik zaten var; ContentSeeder atlandı.');

            return;
        }

        $this->settings();
        $quotes = $this->quotes();
        $this->imprints();
        $this->timeline();
        $this->people();
        $this->books();
        $this->press();
        $this->events();
        $this->pages($quotes);
        $this->menus();
    }

    /** Hikâye › Kısaca: kısa biyografi ve künye satırları (panelden değiştirilebilir) */
    public static function aboutBrief(): array
    {
        return [
            'bio' => [
                'tr' => "Yelda Cumalıoğlu, Hacettepe Üniversitesi İktisat Bölümü'nün ardından yaklaşık on beş yıl Dışişleri, TİKA ve AB Genel Sekreterliği'nde görev yaptı. 2005'te ilk romanı Yüzünü Güneşe Çevirenler'i yayımladı; bir yıl sonra Destek Yayınları'nı kurdu ve yayınevinin ilk kitabı ilk ayında on bir baskı yaptı. On yılda yaklaşık yedi yüz kitap yayımlayan Destek, çok satan listelerine pek çok yeni isim kazandırdı. Bugün Karakarga'dan Nox'a yedi markadan oluşan Destek ailesinin kurucusudur.",
                'en' => "Yelda Cumalıoğlu studied economics at Hacettepe University and spent some fifteen years in public service at the Ministry of Foreign Affairs, TİKA and the Secretariat General for EU Affairs. In 2005 came a first novel, Yüzünü Güneşe Çevirenler; a year later, Destek Yayınları, whose very first book went through eleven printings in its first month. Within a decade Destek had published some seven hundred books and brought many new names to the bestseller lists. Today Cumalıoğlu is the founder of the Destek family of seven imprints, from Karakarga to Nox.",
            ],
            'facts' => [
                ['label' => ['tr' => 'Eğitim', 'en' => 'Education'], 'value' => ['tr' => 'Hacettepe Üniversitesi, İktisat', 'en' => 'Hacettepe University, Economics']],
                ['label' => ['tr' => 'Kamu', 'en' => 'Public service'], 'value' => ['tr' => 'Dışişleri · TİKA · AB Genel Sekreterliği', 'en' => 'Foreign Affairs · TİKA · EU Secretariat General']],
                ['label' => ['tr' => 'İlk roman', 'en' => 'First novel'], 'value' => ['tr' => '2005 · Yüzünü Güneşe Çevirenler', 'en' => '2005 · Yüzünü Güneşe Çevirenler']],
                ['label' => ['tr' => 'Kuruluş', 'en' => 'Founded'], 'value' => ['tr' => 'Destek Yayınları, 2006', 'en' => 'Destek Yayınları, 2006']],
            ],
        ];
    }

    protected function settings(): void
    {
        Setting::put('general', [
            'site_name' => 'Yelda Cumalıoğlu',
            'monogram' => 'YC',
            'tagline' => ['tr' => 'Yayıncı · Yazar · Destek Medya Grubu Kurucusu', 'en' => 'Publisher · Author · Founder of Destek Media Group'],
            'en_enabled' => true,
        ]);
        // Geçici imza (panelden "Görseller › İmza" ile değiştirilebilir)
        \Illuminate\Support\Facades\Storage::disk('public')->put('site/signature.svg', file_get_contents(database_path('seeders/assets/signature.svg')));
        Setting::put('media', ['presskit' => [], 'signature' => 'site/signature.svg']);
        Setting::put('about', self::aboutBrief());
        Setting::put('contact', [
            'intro' => [
                'tr' => 'Basın, yayın hakları, etkinlik davetleri ve iş birlikleri için aşağıdaki formu kullanabilirsiniz.',
                'en' => 'For press, rights, event invitations and collaborations, please use the form below.',
            ],
            'newsletter_heading' => ['tr' => 'Yeni sayfalardan *haberdar* olun.', 'en' => 'Hear about *new pages*.'],
            'topics' => [
                ['key' => 'basin', 'label' => ['tr' => 'Basın ve röportaj', 'en' => 'Press & interviews'], 'email' => null],
                ['key' => 'haklar', 'label' => ['tr' => 'Yayın hakları', 'en' => 'Rights'], 'email' => null],
                ['key' => 'etkinlik', 'label' => ['tr' => 'Etkinlik daveti', 'en' => 'Event invitation'], 'email' => null],
                ['key' => 'diger', 'label' => ['tr' => 'Diğer', 'en' => 'Other'], 'email' => null],
            ],
        ]);
        Setting::put('social', ['accounts' => [
            ['platform' => 'instagram', 'label' => 'Instagram', 'handle' => '@yeldac7', 'url' => 'https://www.instagram.com/yeldac7/'],
            ['platform' => 'linkedin', 'label' => 'LinkedIn', 'handle' => 'Yelda Cumalıoğlu', 'url' => 'https://tr.linkedin.com/in/yelda-cumalioglu-34501212'],
            ['platform' => 'x', 'label' => 'X', 'handle' => '@yeldac', 'url' => 'https://x.com/yeldac'],
        ]]);
        Setting::put('seo', [
            'title' => ['tr' => 'Yelda Cumalıoğlu — Yayıncı ve Yazar', 'en' => 'Yelda Cumalıoğlu — Publisher and Author'],
            'description' => [
                'tr' => 'Destek Medya Grubu\'nun kurucusu yayıncı ve yazar Yelda Cumalıoğlu\'nun kişisel sitesi ve dijital arşivi.',
                'en' => 'The personal website and digital archive of publisher and author Yelda Cumalıoğlu, founder of Destek Media Group.',
            ],
            'indexable' => true,
        ]);
        Setting::put('appearance', ['default_theme' => 'auto', 'accent' => '#6E1A1F', 'gold' => '#A8864A', 'paper_texture' => true, 'animations' => true]);
        Setting::put('legal', [
            'privacy' => ['tr' => '<p>KVKK aydınlatma metni yönetim panelinden eklenecektir.</p>', 'en' => '<p>The privacy notice will be added from the admin panel.</p>'],
            'cookies' => ['tr' => '<p>Bu site yalnızca zorunlu çerezleri kullanır. Ziyaret istatistikleri yalnızca onayınızla etkinleşir.</p>', 'en' => '<p>This site uses essential cookies only. Visit statistics are enabled only with your consent.</p>'],
        ]);
    }

    protected function quotes(): array
    {
        $rows = [
            ['tr' => 'Benim rakibim diğer yayınevleri değil, *cehalet.*', 'en' => 'My rival is not other publishers, but *ignorance.*', 'source' => 'Sabah Pazar', 'year' => '2015'],
            ['tr' => 'Ben yayıncılığı iş olarak değil, *aşk* olarak görüyorum.', 'en' => 'I see publishing not as a business, but as *love.*', 'source' => 'Sabah Pazar', 'year' => '2015'],
            ['tr' => 'Uçurtmalar rüzgârla değil, *rüzgâra karşı* havalanır.', 'en' => 'Kites rise not with the wind, but *against* it.', 'source' => 'Yeni Asır', 'year' => '2014'],
            ['tr' => 'Hüzün tercihtir, mutluluksa *devrim.*', 'en' => 'Sorrow is a choice; happiness is a *revolution.*', 'source' => 'Yeni Asır', 'year' => '2014'],
            ['tr' => 'Türkiye\'nin fikir hayatının *zenginliğine* inanıyoruz.', 'en' => 'We believe in the *richness* of Turkey\'s intellectual life.', 'source' => 'HT Hayat', 'year' => '2012'],
        ];
        $ids = [];
        foreach ($rows as $i => $r) {
            $ids[] = Quote::create(['text' => ['tr' => $r['tr'], 'en' => $r['en']], 'source' => $r['source'], 'year' => $r['year'], 'sort' => $i])->id;
        }

        return $ids;
    }

    protected function imprints(): void
    {
        $rows = [
            ['Destek Yayınları', 'Destek', '#6E1A1F', '#F1E3CC', 142, '2006', null, 'https://destekmedyagrubu.com',
                ['tr' => 'Edebiyat · Araştırma · Anı', 'en' => 'Literature · Non-fiction · Memoir'],
                ['tr' => '<p>Grubun ilk ve ana evi. Edebiyat, araştırma-inceleme, anı-biyografi ve çeviri edebiyat alanlarında yerli yazarları okurla buluşturur, dünya edebiyatını Türkçeye kazandırır.</p>', 'en' => '<p>The group\'s first and flagship house, publishing literature, non-fiction, memoir and translated fiction.</p>']],
            ['Karakarga', null, '#1A1816', '#E9E1D0', 118, null, null, null,
                ['tr' => 'Çizgi roman · Grafik roman', 'en' => 'Comics · Graphic novels'],
                ['tr' => '<p>Alışılmışın dışında hikâye anlatan çizerlere alan açan grafik roman ve çizgi roman evi.</p>', 'en' => '<p>A home for graphic novels and comics that tell unconventional stories.</p>']],
            ['Beyaz Baykuş', null, '#E7E1D3', '#22201C', 150, null, null, null,
                ['tr' => 'Bilim · Sanat · Dünya edebiyatı', 'en' => 'Science · Art · World literature'],
                ['tr' => '<p>Bilimden sanata, ekolojiden felsefeye uzanan kitaplar ve dünya edebiyatından seçkin çeviriler.</p>', 'en' => '<p>Books from science to art, ecology to philosophy, and selected world literature in translation.</p>']],
            ['Nox Yayınları', 'Nox', '#141A2E', '#D9B77A', 132, '2024', 'Ece Çavuşlu', null,
                ['tr' => 'Gerilim · Romantik · Korku · Fantastik', 'en' => 'Thriller · Romance · Horror · Fantasy'],
                ['tr' => '<p>Adını Latincede “gece” anlamına gelen kelimeden alan tür edebiyatı evi: romantik komediden gerilime, korkudan fantastiğe ve polisiyeye.</p>', 'en' => '<p>Named after the Latin word for “night”: a genre fiction house spanning romance, thriller, horror, fantasy and crime.</p>']],
            ['Athica Books', 'Athica', '#2D3A66', '#F0E6D2', 110, null, null, null,
                ['tr' => 'Manga · Manhwa · Webtoon', 'en' => 'Manga · Manhwa · Webtoon'],
                ['tr' => '<p>Japon mangası, Kore manhwa ve webtoon\'ları ile ödüllü fantastik ve bilimkurgu eserleri genç yetişkin okurla buluşturur.</p>', 'en' => '<p>Manga, manhwa, webtoons and award-winning fantasy and science fiction for young adult readers.</p>']],
            ['Genç Destek', null, '#3F6B5A', '#F1E9D6', 126, '2015', 'Özlem Esmergül', null,
                ['tr' => '8–12 yaş', 'en' => 'Ages 8–12'],
                ['tr' => '<p>Tarih, bilim, felsefe, kurgu ve çizgi romanı genç okurlara taşıyan ev.</p>', 'en' => '<p>History, science, philosophy, fiction and comics for young readers.</p>']],
            ['Destek Çocuk', null, '#B8743A', '#FFF6E6', 100, null, null, null,
                ['tr' => 'Çocuk kitapları', 'en' => 'Children\'s books'],
                ['tr' => '<p>İlk okuma sevgisinin filizlendiği raf.</p>', 'en' => '<p>The shelf where a love of reading first takes root.</p>']],
        ];

        foreach ($rows as $i => [$name, $short, $color, $text, $h, $year, $editor, $web, $tagline, $desc]) {
            $imprint = Imprint::create([
                'name' => $name, 'short_name' => $short, 'color' => $color, 'text_color' => $text, 'spine_height' => $h,
                'founded_year' => $year, 'editor' => $editor, 'website' => $web, 'tagline' => $tagline, 'description' => $desc, 'sort' => $i,
            ] + array_combine(['spine_width', 'binding', 'foil'], [
                [68, 'leather', 'gold'], [58, 'cloth', 'silver'], [64, 'paper', 'gold'], [60, 'leather', 'gold'],
                [56, 'cloth', 'silver'], [62, 'cloth', 'gold'], [72, 'paper', 'gold'],
            ][$i] ?? [62, 'cloth', 'gold']));
            self::attachLogo($imprint);
        }
    }

    /**
     * Resmî logolar (destekmedyagrubu.com) arka planı şeffaflaştırılıp kırpılmış olarak
     * database/seeders/assets/imprints/{slug}.png içinde durur; panelden değiştirilebilir.
     */
    public static function attachLogo(Imprint $imprint): void
    {
        // {slug}.png gündüz, {slug}-dark.png gece teması (siyahlar açık tona çevrilmiş)
        foreach (['logo' => '', 'logo_dark' => '-dark'] as $collection => $suffix) {
            $file = database_path("seeders/assets/imprints/{$imprint->slug}{$suffix}.png");
            if (is_file($file) && ! $imprint->hasMedia($collection)) {
                $imprint->copyMedia($file)->usingName($imprint->name)->toMediaCollection($collection);
            }
        }
    }

    public static function attachCover(Book $book): void
    {
        // Gerçek kapak taramaları: assets/books/{slug}.jpg
        $file = database_path("seeders/assets/books/{$book->slug}.jpg");
        if (is_file($file) && ! $book->hasMedia('cover')) {
            $book->copyMedia($file)->usingName($book->title)->toMediaCollection('cover');
        }
    }

    protected function timeline(): void
    {
        $rows = [
            [['tr' => 'Kamu yılları', 'en' => 'Public service'], ['tr' => 'Devletin koridorları', 'en' => 'Corridors of the state'],
                ['tr' => 'Hacettepe İktisat\'ın ardından Dışişleri, TİKA ve AB Genel Sekreterliği\'nde yaklaşık on beş yıl.', 'en' => 'After economics at Hacettepe, some fifteen years in the Foreign Ministry, TİKA and the EU Secretariat-General.']],
            [['tr' => '2005', 'en' => '2005'], ['tr' => 'İlk roman', 'en' => 'A first novel'],
                ['tr' => 'Yüzünü Güneşe Çevirenler — kapıları tek tek çalınarak basılan bir ilk kitap.', 'en' => 'Yüzünü Güneşe Çevirenler — a debut that found a publisher door by door.']],
            [['tr' => '2006', 'en' => '2006'], ['tr' => 'Destek doğuyor', 'en' => 'Destek is born'],
                ['tr' => 'Kendi yayınevini kuruyor; ilk kitap ilk ayında on bir baskı yapıyor.', 'en' => 'She founds her own house; its first book runs to eleven printings in a month.']],
            [['tr' => '2015', 'en' => '2015'], ['tr' => 'Yazar yaratan yayıncı', 'en' => 'A publisher who makes authors'],
                ['tr' => 'On yılda yaklaşık yedi yüz kitap; çok satan listelerine yeni isimler kazandıran bir keşif gücü.', 'en' => 'Some seven hundred books in ten years, and a knack for discovering bestselling new voices.']],
            [['tr' => 'Bugün', 'en' => 'Today'], ['tr' => 'Yedi marka, tek aile', 'en' => 'Seven imprints, one family'],
                ['tr' => 'Karakarga\'dan Nox\'a, edebiyatın her rafında bir Destek evi.', 'en' => 'From Karakarga to Nox, a Destek house on every shelf of literature.']],
        ];
        foreach ($rows as $i => [$period, $title, $body]) {
            TimelineEntry::create(['period' => $period, 'title' => $title, 'body' => $body, 'sort' => $i]);
        }
    }

    protected function people(): void
    {
        foreach (['Uğur Koşar', 'Kahraman Tazeoğlu', 'Metin Hara', 'Azra Kohen', 'Ahmet Batman', 'Hakan Mengüç'] as $i => $name) {
            Person::create(['name' => $name, 'is_discovery' => true, 'sort' => $i]);
        }
    }

    protected function books(): void
    {
        $destek = Imprint::where('slug', 'destek-yayinlari')->first();
        $yelda = Person::create(['name' => 'Yelda Cumalıoğlu', 'is_discovery' => false, 'sort' => 99]);

        $b1 = Book::create([
            'title' => 'Yüzünü Güneşe Çevirenler', 'is_own' => true, 'published_on' => '2005-11-09', 'page_count' => 153,
            'cover_color' => '#E6E0D2', 'format' => 'Roman',
            'description' => ['tr' => '<p>İlk romanım. Yıllarca başkalarının cümlelerini kitaba dönüştürdükten sonra bir gün kendi cümlelerimle baş başa kaldım. Bu kitap, en karanlık günde bile yüzünü ışığa dönmeyi seçenlere yazılmış bir selam.</p>', 'en' => '<p>My first novel. After years of turning other people\'s sentences into books, one day I found myself alone with my own. This book is a greeting to those who choose to turn their faces to the light, even on the darkest day.</p>'],
        ]);
        $b2 = Book::create([
            'title' => 'Aşkolsun', 'subtitle' => 'Mutluluk Devrimi', 'is_own' => true, 'imprint_id' => $destek?->id, 'published_on' => '2013-10-10', 'page_count' => 280,
            'cover_color' => '#2A2A31', 'format' => 'Roman',
            'description' => ['tr' => '<p>Mutluluğun bir şans değil, her sabah yeniden verilen bir karar olduğuna inanıyorum. Aşkolsun, hayata küsmek yerine ona gülümsemeyi seçenler için; benim küçük mutluluk devrimim.</p>', 'en' => '<p>I believe happiness is not luck but a decision made anew every morning. Aşkolsun is for those who choose to smile at life instead of turning away from it; my own small revolution of happiness.</p>'],
        ]);
        foreach ([$b1, $b2] as $b) {
            $b->contributors()->create(['person_id' => $yelda->id, 'role' => 'author']);
            self::attachCover($b);
        }
    }

    protected function press(): void
    {
        $rows = [
            ['Türkiye\'nin fikir hayatının zenginliğine inanıyoruz', 'HT Hayat', 'interview', '2012-04-11', 'Ayla Ceyhan', 'https://hthayat.haberturk.com/turkiyenin-fikir-hayatinin-zenginligine-inaniyoruz-1005202'],
            ['Hüzün tercihtir, mutluluksa devrim!', 'Yeni Asır', 'interview', '2014-04-27', 'Şafak İnce', 'https://www.yeniasir.com.tr/sarmasik/2014/04/27/huzun-tercihtir-mutluluksa-devrim'],
            ['Arkamızdan konuşanlar yazarlarıma ahlaksız teklifte bulunuyor', 'Sabah Pazar', 'interview', '2015-05-17', 'Olkan Özyurt', 'https://www.sabah.com.tr/pazar/2015/05/17/arkamizdan-konusanlar-yazarlarima-ahlaksiz-teklifte-bulunuyor'],
            ['Destek: Creative, innovative, risk-bearing Turkish publishing house', 'Daily Sabah', 'news', '2022-09-30', 'İrem Yaşar', 'https://www.dailysabah.com/arts/destek-creative-innovative-risk-bearing-turkish-publishing-house/news'],
        ];
        foreach ($rows as $i => [$title, $outlet, $type, $date, $author, $url]) {
            PressItem::create(['title' => ['tr' => $title], 'outlet' => $outlet, 'type' => $type, 'published_on' => $date, 'author' => $author, 'url' => $url, 'is_featured' => $i === 2]);
        }
        PressItem::query()->where('outlet', 'Sabah Pazar')->update(['quote' => json_encode(['tr' => 'Benim rakibim diğer yayınevleri değil, cehalet.', 'en' => 'My rival is not other publishers, but ignorance.'], JSON_UNESCAPED_UNICODE)]);
    }

    protected function events(): void
    {
        Event::create([
            'title' => ['tr' => '7. Open Stage Awards', 'en' => '7th Open Stage Awards'],
            'type' => 'award',
            'starts_at' => '2026-12-02 20:00:00',
            'venue' => 'Hyatt Regency Ataköy',
            'city' => 'İstanbul',
            'description' => ['tr' => '<p>Yelda Cumalıoğlu, 7. Open Stage Awards gecesinde ödül alan isimler arasında yer aldı.</p>', 'en' => '<p>Yelda Cumalıoğlu was among the honourees at the 7th Open Stage Awards.</p>'],
        ]);
    }

    protected function pages(array $quoteIds): void
    {
        $b = fn (string $type, array $data) => ['type' => $type, 'data' => $data + ['hidden' => false, 'anchor' => null]];

        Page::create([
            'title' => ['tr' => 'Ana sayfa', 'en' => 'Home'],
            'slug' => 'ana-sayfa',
            'template' => 'home',
            'sort' => 0,
            'blocks' => [
                $b('hero', [
                    'eyebrow_left' => ['tr' => 'Kitaplık · No. 01', 'en' => 'Ex Libris · No. 01'],
                    'eyebrow_right' => ['tr' => "İstanbul · 2006'dan beri", 'en' => 'Istanbul · since 2006'],
                    'line_1' => ['tr' => 'Yelda', 'en' => 'Yelda'],
                    'line_2' => ['tr' => 'Cumalıoğlu', 'en' => 'Cumalıoğlu'],
                    'roles' => ['tr' => 'Yayıncı, Yazar, Destek Medya Grubu Kurucusu', 'en' => 'Publisher, Author, Founder of Destek Media Group'],
                    'stamp' => ['tr' => 'KİTAPLA BÜYÜYEN BİR HAYAT · 2006 ·', 'en' => 'A LIFE GROWN WITH BOOKS · 2006 ·'],
                    'stamp_letters' => 'yc',
                    'quote_id' => $quoteIds[1] ?? null,
                    'numbered' => false,
                ]),
                $b('ribbon', ['source' => 'imprints', 'numbered' => false]),
                $b('stats', [
                    'heading' => ['tr' => 'Bir yayınevinin *künyesi*', 'en' => 'The *colophon* of a publisher'],
                    'note' => ['tr' => 'Destek Medya Grubu · İstanbul · MMVI', 'en' => 'Destek Media Group · Istanbul · MMVI'],
                    'numbered' => true,
                    'items' => [
                        ['value' => 2006, 'suffix' => null, 'plain' => true, 'plus' => false, 'label' => ['tr' => 'Kuruluş', 'en' => 'Founded'], 'text' => ['tr' => "Destek Yayınları'nın kuruluşu; ilk kitap ilk ayında on bir baskı.", 'en' => 'Destek is founded; its first book runs to eleven printings in a month.']],
                        ['value' => 2800, 'suffix' => null, 'plain' => false, 'plus' => true, 'label' => ['tr' => 'Katalog', 'en' => 'Catalogue'], 'text' => ['tr' => 'Yayımlanan başlık; her ay yirmiye yakın yeni kitap.', 'en' => 'Titles published, with some twenty new books each month.']],
                        ['value' => 7, 'suffix' => null, 'plain' => false, 'plus' => false, 'label' => ['tr' => 'Markalar', 'en' => 'Imprints'], 'text' => ['tr' => 'Edebiyattan mangaya, çocuktan tür edebiyatına yayın markası.', 'en' => 'Imprints, from literature to manga, children\'s books to genre fiction.']],
                        ['value' => 4, 'suffix' => 'mn', 'plain' => false, 'plus' => false, 'label' => ['tr' => 'Okur', 'en' => 'Readers'], 'text' => ['tr' => 'Her yıl okurla buluşan kitap.', 'en' => 'Books reaching readers every year.']],
                    ],
                ]),
                $b('shelf', ['heading' => ['tr' => 'Raftaki *evler*', 'en' => 'Houses on the *shelf*'], 'numbered' => true]),
                $b('timeline', ['heading' => ['tr' => 'Rüzgâra *karşı* bir hikâye', 'en' => 'A story *against* the wind'], 'button' => ['tr' => 'Hikâyenin tamamı', 'en' => 'The full story'], 'limit' => 5, 'numbered' => true]),
                $b('quotes', ['quote_ids' => [], 'interval' => 7, 'numbered' => false]),
                $b('writings', ['heading' => ['tr' => '*Kalemimden*', 'en' => 'From my *pen*'], 'show_books' => true, 'posts' => 3, 'signature' => true, 'note' => ['tr' => 'Yıllarca başkalarının hikâyelerine eşlik ettim. Kalemi elime aldığımda ise kendi hikâyeni okurla paylaşmanın *ne büyük bir cesaret* istediğini öğrendim.', 'en' => 'For years I walked alongside other people\'s stories. When I finally picked up the pen, I learned how much *courage* it takes to share your own story with a reader.'], 'button' => ['tr' => 'Tüm yazılar', 'en' => 'All writings'], 'numbered' => true]),
                $b('archive', ['heading' => ['tr' => 'Arşivden *sayfalar*', 'en' => 'Pages from the *archive*'], 'limit' => 3, 'button' => ['tr' => 'Arşive gir', 'en' => 'Enter the archive'], 'numbered' => true]),
                $b('press', ['heading' => ['tr' => '*Basında*', 'en' => 'In the *press*'], 'limit' => 3, 'button' => ['tr' => 'Tüm basın kayıtları', 'en' => 'All press'], 'numbered' => true]),
                $b('events', ['heading' => ['tr' => '*Etkinlikler*', 'en' => '*Events*'], 'limit' => 3, 'button' => ['tr' => 'Tüm etkinlikler', 'en' => 'All events'], 'numbered' => true]),
            ],
        ]);
    }

    protected function menus(): void
    {
        $header = ['about' => ['Hikâye', 'Story'], 'imprints.index' => ['Yayınevleri', 'Imprints'], 'writings.index' => ['Kalemimden', 'Writings'],
            'archive.index' => ['Arşiv', 'Archive'], 'press.index' => ['Basında', 'Press'], 'contact' => ['İletişim', 'Contact']];
        $i = 0;
        foreach ($header as $route => [$tr, $en]) {
            MenuItem::create(['location' => 'header', 'label' => ['tr' => $tr, 'en' => $en], 'link_type' => 'route', 'route_name' => $route, 'sort' => $i++]);
        }
        $footer = ['contact' => ['Basın ve röportaj', 'Press & interviews'],
            'books.index' => ['Kitaplar', 'Books'], 'events.index' => ['Etkinlikler', 'Events'], 'people.index' => ['Yazarlar', 'Authors']];
        $i = 0;
        foreach ($footer as $route => [$tr, $en]) {
            MenuItem::create(['location' => 'footer', 'label' => ['tr' => $tr, 'en' => $en], 'link_type' => 'route', 'route_name' => $route, 'sort' => $i++]);
        }
    }
}
