<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SubscriberResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Subscriber::class;

    protected static ?string $slug = 'aboneler';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static string|\UnitEnum|null $navigationGroup = Nav::CONTACT;

    protected static ?string $modelLabel = 'abone';

    protected static ?string $pluralModelLabel = 'Bülten aboneleri';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')->label('E-posta')->email()->required()->unique(ignoreRecord: true),
            Select::make('locale')->label('Dil')->options(['tr' => 'Türkçe', 'en' => 'English'])->default('tr'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('writeAll')->label('Tüm abonelere e-posta yaz')->icon('heroicon-o-paper-airplane')
                    ->url(fn () => NewsletterResource::getUrl('create')),
                Action::make('export')->label('CSV indir')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(function () {
                        $rows = Subscriber::active()->orderBy('created_at')->get(['email', 'locale', 'created_at']);

                        return response()->streamDownload(function () use ($rows) {
                            $out = fopen('php://output', 'w');
                            fwrite($out, "\xEF\xBB\xBF");
                            fputcsv($out, ['E-posta', 'Dil', 'Kayıt tarihi']);
                            foreach ($rows as $r) {
                                fputcsv($out, [$r->email, $r->locale, $r->created_at->format('d.m.Y H:i')]);
                            }
                            fclose($out);
                        }, 'bulten-aboneleri-'.now()->format('Y-m-d').'.csv');
                    }),
            ])
            ->columns([
                TextColumn::make('email')->label('E-posta')->searchable()->copyable(),
                TextColumn::make('locale')->visibleFrom('md')->label('Dil')->badge(),
                TextColumn::make('status')->label('Durum')->badge()
                    ->getStateUsing(fn (Subscriber $record) => $record->status())
                    ->formatStateUsing(fn ($state) => ['active' => 'Aktif', 'pending' => 'Onay bekliyor', 'left' => 'Ayrıldı'][$state])
                    ->color(fn ($state) => ['active' => 'success', 'pending' => 'warning', 'left' => 'gray'][$state])
                    ->tooltip(fn (Subscriber $record) => match ($record->status()) {
                        'pending' => 'E-postasındaki onay bağlantısına henüz tıklamadı; bülten gönderilmez.',
                        'left' => 'Ayrıldı: '.$record->unsubscribed_at->format('d.m.Y H:i'),
                        default => $record->confirmed_at ? 'Onay: '.$record->confirmed_at->format('d.m.Y H:i') : null,
                    }),
                TextColumn::make('created_at')->visibleFrom('md')->label('Kayıt')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')->label('Durum')
                    ->options(['active' => 'Aktif', 'pending' => 'Onay bekliyor', 'left' => 'Ayrıldı'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'active' => $query->active(),
                        'pending' => $query->pending(),
                        'left' => $query->whereNotNull('unsubscribed_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([DeleteAction::make()])
            ->toolbarActions([
                BulkAction::make('write')->label('Seçililere e-posta yaz')->icon('heroicon-o-paper-airplane')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, BulkAction $action) {
                        // yalnızca aktif (onaylı, ayrılmamış) seçilenler alıcı olur
                        $ids = $records->filter(fn (Subscriber $s) => $s->status() === 'active')->modelKeys();
                        $action->redirect(NewsletterResource::getUrl('create', ['aboneler' => implode(',', $ids) ?: '0']));
                    }),
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSubscribers::route('/')];
    }
}
