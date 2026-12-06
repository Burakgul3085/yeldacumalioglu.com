<?php

namespace Database\Seeders;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\PressItem;
use Illuminate\Database\Seeder;

/**
 * Arşivin ilk kayıtları — yalnızca sitede zaten bulunan gerçek bilgilerden:
 *  - "Basından kupürler": Basında'daki her haber bir kupür kaydı olur ve o habere bağlanır.
 *  - "İlk baskılar": yazarın kendi kitaplarının ilk baskı kapakları.
 * Arşivde kayıt varsa hiçbir şey yapmaz; panelden eklenenlere dokunmaz.
 */
class ArchiveSeeder extends Seeder
{
    public function run(): void
    {
        if (ArchiveItem::query()->exists()) {
            $this->command?->info('Arşivde kayıt var; ArchiveSeeder atlandı.');

            return;
        }

        $this->clippings();
        $this->firstEditions();
    }

    protected function clippings(): void
    {
        $press = PressItem::published()->orderBy('published_on')->get();
        if ($press->isEmpty()) {
            return;
        }

        $album = ArchiveCollection::create([
            'title' => ['tr' => 'Basından kupürler', 'en' => 'From the press'],
            'slug' => 'basindan-kupurler',
            'description' => [
                'tr' => '<p>Röportajlardan ve haberlerden kesilip saklanan sayfalar: yıllar içinde gazetelerde kalan izler.</p>',
                'en' => '<p>Pages cut from interviews and news stories and kept: the traces left in the papers over the years.</p>',
            ],
            'visibility' => 'public',
            'sort' => 1,
        ]);

        foreach ($press as $p) {
            $quote = trim((string) $p->t('quote', 'tr'));
            $by = $p->author;
            $kind = ['tr' => $p->type === 'interview' ? 'Söyleşi' : 'Haber', 'en' => $p->type === 'interview' ? 'Interview by' : 'Report by'];
            $desc = fn (string $l) => collect([
                $quote !== '' && $l === 'tr' ? '<p>“'.e($quote).'”</p>' : null,
                $by ? '<p>'.$kind[$l].($l === 'tr' ? ': ' : ' ').e($by).'</p>' : null,
            ])->filter()->join('');

            $item = ArchiveItem::create([
                'title' => $p->getAttribute('title'),
                'type' => 'clipping',
                'description' => array_filter(['tr' => $desc('tr'), 'en' => $desc('en')]),
                'date' => $p->published_on,
                'date_precision' => $p->published_on ? 'day' : 'unknown',
                'source' => $p->outlet,
                'source_url' => $p->url,
                'visibility' => 'public',
                'is_featured' => (bool) $p->is_featured,
            ]);
            $item->collections()->attach($album);
            $p->update(['archive_item_id' => $item->id]);
        }
    }

    protected function firstEditions(): void
    {
        $books = Book::published()->where('is_own', true)->with(['media', 'imprint'])->orderBy('published_on')->get();
        if ($books->isEmpty()) {
            return;
        }

        $album = ArchiveCollection::create([
            'title' => ['tr' => 'İlk baskılar', 'en' => 'First editions'],
            'slug' => 'ilk-baskilar',
            'description' => [
                'tr' => '<p>Yazarın kendi kitapları, ilk baskılarının kapaklarıyla.</p>',
                'en' => "<p>The author's own books, as their first editions first appeared.</p>",
            ],
            'visibility' => 'public',
            'sort' => 0,
        ]);

        $trOrd = ['ilk', 'ikinci', 'üçüncü', 'dördüncü', 'beşinci', 'altıncı', 'yedinci', 'sekizinci', 'dokuzuncu', 'onuncu'];
        $enOrd = ['first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth'];

        foreach ($books as $i => $b) {
            $no = $i + 1;
            $item = ArchiveItem::create([
                'title' => ['tr' => $b->title.' — ilk baskı kapağı', 'en' => $b->title.' — first edition cover'],
                'type' => 'document',
                'description' => [
                    'tr' => '<p>Yazarın '.($trOrd[$i] ?? $no.'.').' kitabı <em>'.e($b->title).'</em>, ilk baskısının kapağıyla.'.($b->imprint ? ' Yayınevi: '.e($b->imprint->name).'.' : '').'</p>',
                    'en' => "<p>The author's ".($enOrd[$i] ?? 'no. '.$no).' book, <em>'.e($b->title).'</em>, as its first edition appeared.'.($b->imprint ? ' Published by '.e($b->imprint->name).'.' : '').'</p>',
                ],
                'date' => $b->published_on,
                'date_precision' => $b->published_on ? 'month' : 'unknown',
                'source' => $b->imprint?->name,
                'visibility' => 'public',
                'is_featured' => $no === 1,
            ]);
            $item->collections()->attach($album);

            if ($cover = $b->getFirstMedia('cover')) {
                rescue(fn () => $item->addMedia($cover->getPath())->preservingOriginal()->usingName($b->title)->toMediaCollection('files'), report: false);
                if ($no === 1) {
                    rescue(fn () => $album->addMedia($cover->getPath())->preservingOriginal()->usingName($b->title)->toMediaCollection('cover'), report: false);
                }
            }
        }
    }
}
