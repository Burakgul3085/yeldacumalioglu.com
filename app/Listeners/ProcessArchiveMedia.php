<?php

namespace App\Listeners;

use App\Models\ArchiveItem;
use App\Services\ArchiveImporter;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/**
 * Arşive dosya eklendiğinde:
 *  - görselin ölçülerini saklar (galeride yer kaymadan dizilmesi için),
 *  - kaydın türünü ilk dosyadan belirler (fotoğraf, belge, video, ses),
 *  - PDF'in metnini çıkarıp aranabilir yapar.
 */
class ProcessArchiveMedia
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $media = $event->media;

        if ($media->model_type !== (new ArchiveItem)->getMorphClass()) {
            return;
        }

        $mime = (string) $media->mime_type;

        if (str_starts_with($mime, 'image/') && ($size = @getimagesize($media->getPath()))) {
            $media->setCustomProperty('width', (int) $size[0])->setCustomProperty('height', (int) $size[1])->saveQuietly();
        }

        $item = ArchiveItem::find($media->model_id);
        if (! $item) {
            return;
        }

        $first = $item->getMedia('files')->first();
        if ($first && $first->is($media) && blank($item->embed_url)) {
            $item->forceFill(['type' => ArchiveItem::typeFor($mime)])->saveQuietly();
        }

        if ($mime === 'application/pdf' && blank($item->extracted_text)) {
            $text = app(ArchiveImporter::class)->extractPdfText($media->getPath());
            if ($text) {
                $item->forceFill(['extracted_text' => $text])->saveQuietly();
            }
        }
    }
}
