<?php

namespace App\Filament\Resources\Newsletters;

use Filament\Resources\Pages\ViewRecord;

class ViewNewsletter extends ViewRecord
{
    protected static string $resource = NewsletterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            NewsletterResource::retryAction(),
            NewsletterResource::duplicateAction(),
        ];
    }
}
