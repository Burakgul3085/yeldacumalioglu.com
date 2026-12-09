<?php

namespace App\Filament\Resources\Messages;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Mail\MessageReplyMail;
use App\Models\Message;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MessageResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Message::class;

    protected static ?string $slug = 'mesajlar';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static string|\UnitEnum|null $navigationGroup = Nav::CONTACT;

    protected static ?string $modelLabel = 'mesaj';

    protected static ?string $pluralModelLabel = 'Gelen mesajlar';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Message::unread()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextEntry::make('name')->label('Gönderen'),
                TextEntry::make('email')->label('E-posta')->copyable()->url(fn ($record) => 'mailto:'.$record->email),
                TextEntry::make('phone')->label('Telefon')->placeholder('—'),
                TextEntry::make('organization')->label('Kurum')->placeholder('—'),
                TextEntry::make('topic')->label('Konu')->badge(),
                TextEntry::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i'),
            ]),
            TextEntry::make('body')->label('Mesaj')->columnSpanFull()->prose(),
            TextEntry::make('consent_at')->label('KVKK onayı')->dateTime('d.m.Y H:i')->placeholder('—'),
            RepeatableEntry::make('replies')->label('Gönderilen yanıtlar')->columnSpanFull()
                ->visible(fn (Message $record) => $record->replies()->exists())
                ->schema([
                    // durum her yanıtta yazılır (gönderilemeyende tarih boş olduğu için hesaplanmış metin kullanılır)
                    TextEntry::make('status')->hiddenLabel()
                        ->state(fn ($record) => ($record->sent_at ? $record->sent_at->format('d.m.Y H:i').' · gönderildi' : 'GÖNDERİLEMEDİ: '.$record->error)
                            .($record->user ? ' · '.$record->user->name : ''))
                        ->color(fn ($record) => $record->sent_at ? 'gray' : 'danger'),
                    TextEntry::make('subject')->hiddenLabel()->weight('bold'),
                    TextEntry::make('body')->hiddenLabel()->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->whereNull('archived_at'))
            ->recordClasses(fn (Message $r) => $r->read_at ? null : 'font-semibold')
            ->columns([
                TextColumn::make('name')->label('Gönderen')->searchable()->description(fn (Message $r) => $r->email),
                TextColumn::make('topic')->visibleFrom('md')->label('Konu')->badge()->color('gray'),
                TextColumn::make('body')->visibleFrom('md')->label('Mesaj')->limit(70)->searchable(),
                IconColumn::make('replied_at')->label('Yanıt')->visibleFrom('md')
                    ->getStateUsing(fn (Message $r) => $r->replied_at !== null)->boolean()
                    ->trueIcon('heroicon-o-check-circle')->falseIcon('heroicon-o-minus')->falseColor('gray')
                    ->tooltip(fn (Message $r) => $r->replied_at ? 'Yanıtlandı: '.$r->replied_at->format('d.m.Y H:i') : 'Henüz yanıtlanmadı'),
                TextColumn::make('created_at')->label('Tarih')->since()->sortable(),
            ])
            ->filters([
                Filter::make('unread')->label('Okunmamışlar')->query(fn ($query) => $query->whereNull('read_at')),
                Filter::make('unanswered')->label('Yanıt bekleyenler')->query(fn ($query) => $query->whereNull('replied_at')),
            ])
            ->recordActions([
                ViewAction::make()->label('Oku')->after(fn (Message $r) => $r->read_at ?: $r->update(['read_at' => now()])),
                static::replyAction(),
                Action::make('archive')->label('Arşivle')->icon('heroicon-o-archive-box-arrow-down')->color('gray')
                    ->action(fn (Message $r) => $r->update(['archived_at' => now(), 'read_at' => $r->read_at ?? now()])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    /**
     * Panelden yanıt: yazılan metin gönderene e-postayla gider (altında kendi mesajı ile).
     * Gönderim beklenerek yapılır; sonuç (gitti / neden gitmedi) hemen söylenir ve mesajın altında saklanır.
     */
    public static function replyAction(): Action
    {
        return Action::make('reply')->label('Yanıtla')->icon('heroicon-o-arrow-uturn-left')->color('primary')
            ->modalHeading(fn (Message $r) => $r->name.' kişisine yanıt')
            ->modalDescription(fn (Message $r) => 'Yanıt '.$r->email.' adresine '.(MailSettings::address() ? MailSettings::address().' adresinden' : 'site e-postasından').' gönderilir. Kişi yanıtladığında e-postası size gelir.')
            ->modalSubmitActionLabel('Gönder')
            ->modalWidth('2xl')
            ->fillForm(fn (Message $r) => [
                'subject' => ($r->locale === 'en' ? 'Re: ' : 'Yanıt: ').($r->topic ?: ($r->locale === 'en' ? 'Your message' : 'Mesajınız')),
                'body' => ($r->locale === 'en' ? 'Dear ' : 'Sayın ').$r->name.",\n\n",
            ])
            ->schema([
                TextInput::make('subject')->label('Konu')->required()->maxLength(200),
                Textarea::make('body')->label('Yanıtınız')->required()->rows(10)->minLength(5)->maxLength(10000)
                    ->helperText(fn (Message $r) => 'Altına kişinin kendi mesajı eklenir.'.($r->locale === 'en' ? ' Mesaj İngilizce sayfadan geldi.' : '')),
            ])
            ->action(function (Message $record, array $data, Action $action) {
                if (! MailSettings::isConfigured()) {
                    Notification::make()->danger()->persistent()->title('Site e-postası ayarlanmamış')
                        ->body('Yanıt gönderebilmek için Site ayarları → E-posta (Gmail) bölümünü doldurun.')->send();
                    $action->halt();
                }

                $reply = $record->replies()->create(['user_id' => auth()->id(), 'subject' => $data['subject'], 'body' => $data['body']]);
                try {
                    MailSettings::apply();
                    Mail::to($record->email, $record->name)->send(new MessageReplyMail($reply));
                    $reply->update(['sent_at' => now()]);
                    $record->update(['replied_at' => now(), 'read_at' => $record->read_at ?? now()]);
                    Notification::make()->success()->title('Yanıt gönderildi')->body($record->email.' adresine e-postayla gitti.')->send();
                } catch (Throwable $e) {
                    report($e);
                    $reply->update(['error' => MailSettings::explain($e)]);
                    Notification::make()->danger()->persistent()->title('Yanıt gönderilemedi')->body(MailSettings::explain($e).' Yazdığınız metin mesajın altında saklandı.')->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessages::route('/')];
    }
}
