<?php

namespace App\Listeners;

use App\Models\ArchiveItem;
use App\Services\ArchiveImporter;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/** Arşive PDF eklendiğinde metnini çıkarıp aranabilir yapar. */
class ProcessArchiveMedia
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $media = $event->media;

        if ($media->model_type !== (new ArchiveItem)->getMorphClass() || $media->mime_type !== 'application/pdf') {
            return;
        }

        $item = ArchiveItem::find($media->model_id);
        if (! $item || filled($item->extracted_text)) {
            return;
        }

        $text = app(ArchiveImporter::class)->extractPdfText($media->getPath());
        if ($text) {
            $item->forceFill(['extracted_text' => $text])->saveQuietly();
        }
    }
}
