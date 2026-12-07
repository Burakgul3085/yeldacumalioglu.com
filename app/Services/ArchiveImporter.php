<?php

namespace App\Services;

use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArchiveImporter
{
    /**
     * Albüme toplu yüklenen dosyaların her birini ayrı bir kayıt yapar.
     * Başlık boş kalır (sonradan yazılabilir); tarih fotoğrafın çekim bilgisinden (EXIF) alınır.
     *
     * @param  array<string>  $paths  "local" diskindeki geçici dosya yolları
     */
    public function importUploaded(array $paths, ?ArchiveCollection $album = null): int
    {
        $disk = Storage::disk('local');
        $sort = $album ? (int) $album->items()->max('archive_collection_item.sort') : 0;
        $count = 0;

        foreach ($paths as $path) {
            $full = $disk->path($path);
            if (! is_file($full)) {
                continue;
            }

            $mime = mime_content_type($full) ?: '';
            $date = $this->exifDate($full, $mime);

            $item = ArchiveItem::create([
                'title' => ['tr' => ''],
                'type' => ArchiveItem::typeFor($mime),
                'visibility' => 'public',
                'date' => $date?->toDateString(),
                'date_precision' => $date ? 'day' : 'unknown',
            ]);

            $item->addMedia($full)->toMediaCollection('files', 'archive');
            $album?->items()->attach($item->id, ['sort' => ++$sort]);
            $count++;
        }

        return $count;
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
            $text = (new \Smalot\PdfParser\Parser)->parseFile($file)->getText();
            $text = preg_replace('/[ \t]+/u', ' ', (string) $text);

            return Str::limit(trim((string) $text), 60000, '');
        } catch (\Throwable) {
            return null;
        }
    }
}
