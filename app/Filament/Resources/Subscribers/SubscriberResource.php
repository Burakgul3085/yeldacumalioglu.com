<?php

namespace App\Filament\Resources\Subscribers;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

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
                IconColumn::make('unsubscribed_at')->label('Aktif')->boolean()->getStateUsing(fn ($record) => $record->unsubscribed_at === null),
                TextColumn::make('created_at')->visibleFrom('md')->label('Kayıt')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->filters([TernaryFilter::make('unsubscribed_at')->label('Abonelik')->nullable()->trueLabel('Ayrılanlar')->falseLabel('Aktifler')])
            ->recordActions([DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSubscribers::route('/')];
    }
}
