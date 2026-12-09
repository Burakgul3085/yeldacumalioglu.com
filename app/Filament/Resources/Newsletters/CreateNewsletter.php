<?php

namespace App\Filament\Resources\Newsletters;

use App\Models\Subscriber;
use Filament\Resources\Pages\CreateRecord;

/** Aboneler listesinden "Seçililere e-posta yaz" ile gelinirse seçilenler hazır gelir (?aboneler=1,2,3) */
class CreateNewsletter extends CreateRecord
{
    protected static string $resource = NewsletterResource::class;

    protected static bool $canCreateAnother = false;

    protected function fillForm(): void
    {
        parent::fillForm();

        $ids = array_filter(array_map('intval', explode(',', (string) request()->query('aboneler'))));
        if ($ids) {
            $ids = Subscriber::active()->whereKey($ids)->pluck('id')->all();
            $this->form->fill(['audience' => 'selected', 'subscriber_ids' => array_map('strval', $ids)]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['status'] = 'draft';
        if (($data['audience'] ?? null) !== 'selected') {
            $data['subscriber_ids'] = null;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Taslak kaydedildi. Kendinize deneme gönderip ardından "Gönder"e basabilirsiniz.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
