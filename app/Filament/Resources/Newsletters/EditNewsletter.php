<?php

namespace App\Filament\Resources\Newsletters;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/** Yalnızca taslaklar düzenlenir; deneme ve gönderim öncesinde yapılan değişiklikler kaydedilir */
class EditNewsletter extends EditRecord
{
    protected static string $resource = NewsletterResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (! $this->getRecord()->isDraft()) {
            $this->redirect(NewsletterResource::getUrl('view', ['record' => $this->getRecord()]));
        }
    }

    protected function getHeaderActions(): array
    {
        $save = fn () => $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

        return [
            NewsletterResource::testAction($save),
            NewsletterResource::sendAction($save),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['audience'] ?? null) !== 'selected') {
            $data['subscriber_ids'] = null;
        }

        return $data;
    }
}
