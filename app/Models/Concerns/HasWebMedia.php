<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Tüm görseller için ortak WebP dönüşümleri: thumb (480), medium (960), large (1800).
 */
trait HasWebMedia
{
    use InteractsWithMedia;

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media && ! str_starts_with((string) $media->mime_type, 'image/')) {
            // PDF için ilk sayfa önizlemesi Imagick/Ghostscript varsa üretilir
            if ($media->mime_type !== 'application/pdf' || ! extension_loaded('imagick')) {
                return;
            }
        }

        $this->addMediaConversion('thumb')->fit(Fit::Max, 480, 480)->format('webp')->quality(82);
        $this->addMediaConversion('medium')->fit(Fit::Max, 960, 960)->format('webp')->quality(82);
        $this->addMediaConversion('large')->fit(Fit::Max, 1800, 1800)->format('webp')->quality(85);
    }

    public function imageUrl(string $collection, string $conversion = 'medium'): ?string
    {
        $media = $this->getFirstMedia($collection);
        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }
}
