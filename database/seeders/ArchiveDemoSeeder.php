<?php

namespace Database\Seeders;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Yalnızca yerel deneme için: arşivin görünüşünü sınamak üzere üç "Deneme albümü" kurar.
 * Görseller sitede zaten bulunan fotoğraflardan ve kitap kapaklarından alınır.
 * Çalıştırma: php artisan db:seed --class=ArchiveDemoSeeder  (DatabaseSeeder'a bağlı değildir)
 * Kaldırma: panelde Arşiv → Albümler'den albümü silmek yeterli (içindeki fotoğraflar da silinir).
 */
class ArchiveDemoSeeder extends Seeder
{
    protected string $tmp;

    public function run(): void
    {
        if (ArchiveCollection::query()->where('slug', 'like', 'deneme-%')->exists()) {
            $this->command?->warn('Deneme albümleri zaten var.');

            return;
        }

        $this->tmp = storage_path('app/demo-archive');
        File::ensureDirectoryExists($this->tmp);

        $photos = collect(File::files(storage_path('app/public/pages')))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
            ->sortBy(fn ($f) => $f->getFilename())->values()
            ->map(fn ($f) => $f->getPathname())->all();

        if (count($photos) < 4) {
            $this->command?->error('storage/app/public/pages içinde en az dört fotoğraf gerekli.');

            return;
        }
        // [kare portre, açık renk bluzlu dik portre, masa başında (uzun dik), koltukta (dik)]
        // Fotoğraflar olduğu gibi eklenir: kesilmez, kırpılmaz, değiştirilmez.
        [$p1, $p2, $p3, $p4] = $photos;

        $office = $this->album('deneme-ofisten-kareler', 'Deneme albümü: Ofisten kareler', 'Test album: At the office',
            '<p>Bu bir <em>deneme albümüdür</em>; galerinin ve büyük görüntüleyicinin nasıl göründüğünü sınamak için kuruldu. Panelden tek tıkla silinebilir.</p>',
            '<p>This is a <em>test album</em>, set up to check the gallery and the viewer. It can be deleted from the panel.</p>', 0);
        $made = [];
        foreach ([
            [$p3, 'Masa başında', 'At the desk', '2023', 'İstanbul', true],
            [$p4, 'Bir öğleden sonra', 'An afternoon', '12 Ekim 2021', 'İstanbul', false],
            [$p2, 'Çalışma odasında', 'In the study', 'Mayıs 2022', 'İstanbul', false],
            [$p1, 'Portre', 'Portrait', '2020', '', false],
        ] as $i => [$file, $tr, $en, $date, $place, $featured]) {
            $made[] = $this->item($office, $i, $file, $tr, $en, $date, $place, $featured);
        }
        // kapak: koltuktaki fotoğraf (öne çıkan "Masa başında" arşiv girişinde görünür)
        $office->update(['cover_item_id' => $made[1]->id]);

        $portraits = $this->album('deneme-portreler', 'Deneme albümü: Portreler', 'Test album: Portraits',
            '<p>Az fotoğraflı bir albümün nasıl durduğunu görmek için üç kare. <em>Deneme</em> amaçlıdır.</p>',
            '<p>Three frames to see how a small album looks. For <em>testing</em> only.</p>', 1);
        foreach ([
            [$p1, 'Portre', 'Portrait', '2020', ''],
            [$p2, '', '', '2020', ''],
            [$p4, '', '', '2019', 'İstanbul'],
        ] as $i => [$file, $tr, $en, $date, $place]) {
            $this->item($portraits, $i, $file, $tr, $en, $date, $place);
        }

        $books = Book::published()->where('is_own', true)->with('media')->orderBy('published_on')->get()
            ->filter(fn (Book $b) => $b->getFirstMedia('cover'));
        if ($books->isNotEmpty()) {
            $covers = $this->album('deneme-kitap-kapaklari', 'Deneme albümü: Kitap kapakları', 'Test album: Book covers',
                '<p>Kitap kapaklarıyla kurulmuş <em>deneme</em> albümü.</p>', '<p>A <em>test</em> album of book covers.</p>', 2);
            foreach ($books->values() as $i => $b) {
                $this->item($covers, $i, $b->getFirstMedia('cover')->getPath(), $b->title, $b->title,
                    $b->published_on ? $b->published_on->translatedFormat('F Y') : '', '');
            }
        }

        File::deleteDirectory($this->tmp);
        $this->command?->info('Deneme albümleri kuruldu.');
    }

    protected function album(string $slug, string $tr, string $en, string $dTr, string $dEn, int $sort): ArchiveCollection
    {
        return ArchiveCollection::create([
            'title' => ['tr' => $tr, 'en' => $en],
            'slug' => $slug,
            'description' => ['tr' => $dTr, 'en' => $dEn],
            'visibility' => 'public',
            'sort' => $sort,
        ]);
    }

    protected function item(ArchiveCollection $album, int $i, string $file, string $tr, string $en, string $date, string $place, bool $featured = false): ArchiveItem
    {
        $item = ArchiveItem::create([
            'title' => array_filter(['tr' => $tr, 'en' => $en]) ?: ['tr' => ''],
            'date_text' => $date,
            'location' => $place ?: null,
            'visibility' => 'public',
            'is_featured' => $featured,
        ]);
        // kopyası eklenir; kaynak dosyaya dokunulmaz
        $copy = $this->tmp.'/'.uniqid('f', true).'.'.pathinfo($file, PATHINFO_EXTENSION);
        File::copy($file, $copy);
        $item->addMedia($copy)->usingFileName(basename($file))->toMediaCollection('files', 'archive');
        $album->items()->attach($item->id, ['sort' => $i + 1]);

        return $item;
    }
}
