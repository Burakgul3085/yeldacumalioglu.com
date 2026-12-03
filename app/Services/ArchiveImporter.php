<?php

namespace App\Services;

use App\Models\ArchiveItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArchiveImporter
{
    /**
     * Panelden toplu yüklenen dosyaları arşiv öğesine dönüştürür.
     *
     * @param  array<string>  $paths  "local" diskindeki geçici dosya yolları
     */
    public function importUploaded(array $paths, string $type, string $visibility, array $collectionIds = []): int
    {
        $disk = Storage::disk('local');
        $count = 0;

        foreach ($paths as $path) {
            $full = $disk->path($path);
            if (! is_file($full)) {
                continue;
            }

            $mime = mime_content_type($full) ?: '';
            $name = pathinfo($path, PATHINFO_FILENAME);
            $date = $this->exifDate($full, $mime);

            $item = ArchiveItem::create([
                'title' => ['tr' => $this->humanize($name)],
                'type' => $type === 'auto' ? $this->guessType($mime) : $type,
                'visibility' => $visibility,
                'date' => $date,
                'date_precision' => $date ? 'day' : 'unknown',
            ]);

            $item->addMedia($full)->toMediaCollection('files', 'archive');

            if ($collectionIds) {
                $item->collections()->sync($collectionIds);
            }
            $count++;
        }

        return $count;
    }

    public function guessType(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/') => 'photo',
            str_starts_with($mime, 'video/') => 'video',
            str_starts_with($mime, 'audio/') => 'audio',
            default => 'document',
        };
    }

    public function humanize(string $filename): string
    {
        $s = preg_replace('/[_\-]+/u', ' ', $filename);
        $s = preg_replace('/\s+/u', ' ', trim((string) $s));

        return Str::ucfirst($s ?: 'Adsız belge');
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
