<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Support\ShowsSiteGuide;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSubscribers extends ManageRecords
{
    use ShowsSiteGuide;

    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [...$this->siteGuideActions(), CreateAction::make()->label('Abone ekle')
            // panelden eklenen kişinin onayı alınmış sayılır
            ->mutateDataUsing(fn (array $data) => [...$data, 'email' => mb_strtolower($data['email']), 'confirmed_at' => now()])];
    }
}
