<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Messages\MessageResource;
use App\Models\Message;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestMessages extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Son gelen mesajlar';

    public function table(Table $table): Table
    {
        return $table
            ->query(Message::query()->whereNull('archived_at')->latest()->limit(5))
            ->paginated(false)
            ->recordUrl(fn () => MessageResource::getUrl())
            ->emptyStateHeading('Henüz mesaj yok')
            ->columns([
                TextColumn::make('name')->label('Gönderen')->description(fn ($record) => $record->email),
                TextColumn::make('topic')->label('Konu')->badge()->color('gray'),
                TextColumn::make('body')->label('Mesaj')->limit(80),
                TextColumn::make('created_at')->label('')->since(),
            ]);
    }
}
