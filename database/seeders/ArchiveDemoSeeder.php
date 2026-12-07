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
        // [kare portre, dik portre, uzun dik (masa başında), dik (koltukta)]
        [$p1, $p2, $p3, $p4] = $photos;

        $office = $this->album('deneme-ofisten-kareler', 'Deneme albümü: Ofisten kareler', 'Test album: At the office',
            '<p>Bu bir <em>deneme albümüdür</em>; galerinin ve büyük görüntüleyicinin nasıl göründüğünü sınamak için kuruldu. Panelden tek tıkla silinebilir.</p>',
            '<p>This is a <em>test album</em>, set up to check the gallery and the viewer. It can be deleted from the panel.</p>', 0);
        $cover = null;
        foreach ([
            [$this->crop($p3, 0, .20, 1, .38, 'masa-genis.jpg'), 'Masa başında', 'At the desk', '2023', 'İstanbul', true],
            [$p2, 'Çalışma odasında', 'In the study', 'Mayıs 2022', 'İstanbul', false],
            [$p4, '', '', '2021', '', false],
            [$this->crop($p4, 0, .32, 1, .42, 'koltuk-genis.jpg'), 'Bir öğleden sonra', 'An afternoon', '12 Ekim 2021', 'İstanbul', false],
            [$p3, 'Okuma saati', 'Reading hour', '', '', false],
            [$p1, '', '', '', '', false],
        ] as $i => [$file, $tr, $en, $date, $place, $isCover]) {
            $item = $this->item($office, $i, $file, $tr, $en, $date, $place, $i === 4);
            if ($isCover) {
                $cover = $item;
            }
        }
        $office->update(['cover_item_id' => $cover?->id]);

        $portraits = $this->album('deneme-portreler', 'Deneme albümü: Portreler', 'Test album: Portraits',
            '<p>Az fotoğraflı bir albümün nasıl durduğunu görmek için üç kare. <em>Deneme</em> amaçlıdır.</p>',
            '<p>Three frames to see how a small album looks. For <em>testing</em> only.</p>', 1);
        foreach ([
            [$p1, 'Portre', 'Portrait', '2020', ''],
            [$this->crop($p2, .12, .02, .76, .5, 'portre-yakin.jpg'), 'Yakın plan', 'Close-up', '2020', ''],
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

    /** Fotoğraftan oranlı bir kesit (x, y, genişlik, yükseklik: 0–1) */
    protected function crop(string $file, float $x, float $y, float $w, float $h, string $name): string
    {
        $src = imagecreatefromstring((string) file_get_contents($file));
        $sw = imagesx($src);
        $sh = imagesy($src);
        $cw = (int) round($sw * $w);
        $ch = (int) round($sh * $h);
        $dst = imagecrop($src, ['x' => (int) round($sw * $x), 'y' => (int) round($sh * $y), 'width' => $cw, 'height' => $ch]);
        $out = $this->tmp.'/'.$name;
        imagejpeg($dst, $out, 90);

        return $out;
    }
}
