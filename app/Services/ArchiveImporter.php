<?php

namespace App\Services;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use Throwable;

class ArchiveImporter
{
    /**
     * Albüme toplu yüklenen dosyaların her birini ayrı bir kayıt yapar.
     * Başlık boş kalır (sonradan yazılabilir); tarih fotoğrafın çekim bilgisinden (EXIF) alınır.
     * Bir dosya işlenemezse (bozuk dosya vb.) o dosya atlanır, diğerleri eklenmeye devam eder.
     *
     * @param  array<string>  $paths  "local" diskindeki geçici dosya yolları
     * @param  array<string, string>  $names  geçici yol => özgün dosya adı
     * @return array{count: int, failed: list<string>}
     */
    public function importUploaded(array $paths, ?ArchiveCollection $album = null, array $names = []): array
    {
        // 200 dosyaya kadar tek istekte işlenir; sunucunun 30 sn sınırı yarıda kesmesin
        @set_time_limit(0);

        $disk = Storage::disk('local');
        $sort = $album ? (int) $album->items()->max('archive_collection_item.sort') : 0;
        $count = 0;
        $failed = [];

        foreach ($paths as $path) {
            $full = $disk->path($path);
            if (! is_file($full)) {
                continue;
            }
            $original = (string) ($names[$path] ?? '');

            $mime = mime_content_type($full) ?: '';
            $date = $this->exifDate($full, $mime);

            $item = ArchiveItem::create([
                'title' => ['tr' => ''],
                'type' => ArchiveItem::typeFor($mime),
                'visibility' => 'public',
                'date' => $date?->toDateString(),
                'date_precision' => $date ? 'day' : 'unknown',
            ]);

            try {
                $adder = $item->addMedia($full);
                if ($original !== '') {
                    $base = pathinfo($original, PATHINFO_FILENAME);
                    $adder->usingName($base)->usingFileName((Str::slug($base) ?: 'dosya').'.'.strtolower(pathinfo($full, PATHINFO_EXTENSION)));
                }
                $adder->toMediaCollection('files', 'archive');
            } catch (Throwable $e) {
                report($e);
                // dosya kaydedildiyse yalnızca küçük boy üretimi aksamıştır: kayıt kalır,
                // sitede özgün dosya gösterilir. Dosya hiç kaydedilmediyse boş kayıt geri alınır.
                if (! $item->media()->exists()) {
                    $item->delete();
                    $disk->delete($path);
                    $failed[] = $original !== '' ? $original : basename($path);

                    continue;
                }
            }

            $album?->items()->attach($item->id, ['sort' => ++$sort]);
            $count++;
        }

        return ['count' => $count, 'failed' => $failed];
    }

    public function exifDate(string $file, string $mime): ?Carbon
    {
        if (! in_array($mime, ['image/jpeg', 'image/tiff'], true) || ! function_exists('exif_read_data')) {
            return null;
        }
        $exif = @exif_read_data($file);
        $raw = $exif['DateTimeOriginal'] ?? $exif['DateTime'] ?? null;
        if (! $raw) {
            return null;
        }

        return rescue(fn () => Carbon::createFromFormat('Y:m:d H:i:s', $raw), null, false);
    }

    /** PDF içindeki metni çıkarır (arama için). */
    public function extractPdfText(string $file): ?string
    {
        try {
            $text = (new Parser)->parseFile($file)->getText();
            $text = preg_replace('/[ \t]+/u', ' ', (string) $text);

            return Str::limit(trim((string) $text), 60000, '');
        } catch (Throwable) {
            return null;
        }
    }
}
