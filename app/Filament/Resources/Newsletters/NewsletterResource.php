<?php

namespace App\Filament\Resources\Newsletters;

use App\Filament\Support\Nav;
use App\Filament\Support\PanelResource;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\MailSettings;
use App\Support\NewsletterSender;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Bülten gönderimleri: taslak yazılır, kendine deneme gönderilir, sonra tüm abonelere,
 * bir dile ya da seçilen abonelere gönderilir. Kime gittiği / gitmediği kayıtlı kalır.
 */
class NewsletterResource extends Resource
{
    use PanelResource;

    protected static ?string $model = Newsletter::class;

    protected static ?string $slug = 'bulten-gonderimleri';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|\UnitEnum|null $navigationGroup = Nav::CONTACT;

    protected static ?string $modelLabel = 'bülten';

    protected static ?string $pluralModelLabel = 'Bülten gönderimleri';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Html::make(fn () => new HtmlString(static::mailWarning()))->visible(fn () => ! MailSettings::isVerified())->columnSpanFull(),
            Grid::make(3)->columnSpanFull()->schema([
                Section::make()->columnSpan(2)->schema([
                    TextInput::make('subject')->label('Konu (e-postanın başlığı)')->required()->maxLength(200),
                    RichEditor::make('body')->label('İçerik')->required()
                        ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('newsletters')->fileAttachmentsVisibility('public')
                        ->extraInputAttributes(['style' => 'min-height: 22rem'])
                        ->helperText('Altına otomatik olarak "abonelikten ayrılın" bağlantısı eklenir.'),
                ]),
                Section::make('Kime gidecek?')->columnSpan(1)->schema([
                    Radio::make('audience')->hiddenLabel()->required()->default('all')->live()
                        ->options(fn () => collect(Newsletter::AUDIENCES)->map(fn ($label, $key) => $key === 'selected'
                            ? $label
                            : $label.' ('.Newsletter::audienceFor($key)->count().')')->all()),
                    Select::make('subscriber_ids')->label('Aboneler')->multiple()->searchable()
                        ->visible(fn (Get $get) => $get('audience') === 'selected')
                        ->required(fn (Get $get) => $get('audience') === 'selected')
                        ->options(fn () => Subscriber::active()->orderBy('email')->limit(1000)->pluck('email', 'id')->all())
                        ->getSearchResultsUsing(fn (string $search) => Subscriber::active()->where('email', 'like', "%{$search}%")->limit(50)->pluck('email', 'id')->all())
                        ->getOptionLabelsUsing(fn (array $values) => Subscriber::whereKey($values)->pluck('email', 'id')->all())
                        ->live(),
                    Html::make(fn (Get $get) => new HtmlString(static::audienceSummary($get('audience'), (array) $get('subscriber_ids')))),
                ]),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(4)->columnSpanFull()->schema([
                TextEntry::make('status')->label('Durum')->badge()->formatStateUsing(fn ($state) => static::statusLabel($state))->color(fn ($state) => static::statusColor($state)),
                TextEntry::make('recipients_count')->label('Alıcı'),
                TextEntry::make('sent_count')->label('Gönderildi')->color('success'),
                TextEntry::make('failed_count')->label('Gönderilemedi')->color(fn ($state) => $state ? 'danger' : 'gray'),
                TextEntry::make('audience')->label('Kime')->formatStateUsing(fn ($state) => Newsletter::AUDIENCES[$state] ?? $state),
                TextEntry::make('sent_at')->label('Gönderim')->dateTime('d.m.Y H:i')->placeholder('—'),
                TextEntry::make('author.name')->label('Hazırlayan')->placeholder('—'),
            ]),
            TextEntry::make('subject')->label('Konu')->columnSpanFull()->weight('bold'),
            TextEntry::make('body')->label('İçerik')->html()->prose()->columnSpanFull(),
            RepeatableEntry::make('failedDeliveries')->label('Gönderilemeyenler')->columnSpanFull()
                ->state(fn (Newsletter $record) => $record->deliveries()->whereNotNull('error')->whereNull('sent_at')->limit(200)->get())
                ->visible(fn (Newsletter $record) => $record->failed_count > 0)
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('email')->hiddenLabel(),
                        TextEntry::make('error')->hiddenLabel()->color('danger'),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll(fn () => Newsletter::where('status', 'sending')->exists() ? '5s' : null)
            ->recordUrl(fn (Newsletter $r) => static::getUrl($r->isDraft() ? 'edit' : 'view', ['record' => $r]))
            ->columns([
                TextColumn::make('subject')->label('Konu')->searchable()->limit(60)
                    ->description(fn (Newsletter $r) => Newsletter::AUDIENCES[$r->audience] ?? null),
                TextColumn::make('status')->label('Durum')->badge()
                    ->formatStateUsing(fn ($state, Newsletter $r) => static::statusLabel($state).($state === 'sending' ? ' · '.($r->sent_count + $r->failed_count).'/'.$r->recipients_count : ''))
                    ->color(fn ($state) => static::statusColor($state)),
                TextColumn::make('sent_count')->label('Giden')->visibleFrom('md')
                    ->formatStateUsing(fn ($state, Newsletter $r) => $r->isDraft() ? '—' : $state.' / '.$r->recipients_count)
                    ->description(fn (Newsletter $r) => $r->failed_count ? $r->failed_count.' gönderilemedi' : null),
                TextColumn::make('sent_at')->label('Gönderim')->dateTime('d.m.Y H:i')->placeholder('Taslak')->sortable()->visibleFrom('md'),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (Newsletter $r) => $r->isDraft()),
                ViewAction::make()->visible(fn (Newsletter $r) => ! $r->isDraft())->url(fn (Newsletter $r) => static::getUrl('view', ['record' => $r])),
                static::retryAction(),
                static::duplicateAction(),
                DeleteAction::make()->visible(fn (Newsletter $r) => $r->status !== 'sending'),
            ]);
    }

    public static function statusLabel(?string $state): string
    {
        return ['draft' => 'Taslak', 'sending' => 'Gönderiliyor', 'sent' => 'Gönderildi'][$state] ?? (string) $state;
    }

    public static function statusColor(?string $state): string
    {
        return ['draft' => 'gray', 'sending' => 'warning', 'sent' => 'success'][$state] ?? 'gray';
    }

    public static function mailWarning(): string
    {
        return '<div style="border-left:3px solid #8a5a00;background:rgba(168,134,74,.12);padding:12px 16px;border-radius:6px;font-size:14px">'
            .'<b style="color:#8a5a00">Site e-postası henüz çalışmıyor.</b> Taslak yazabilirsiniz; göndermek için önce '
            .'Site ayarları → E-posta (Gmail) bölümünden adresinizi ve uygulama şifrenizi girip deneme maili gönderin.</div>';
    }

    public static function audienceSummary(?string $audience, array $ids): string
    {
        $n = Newsletter::audienceFor($audience, $ids)->count();
        $html = '<p style="font-size:14px;margin:0"><b>'.$n.'</b> kişiye gidecek.</p>';
        if ($n > NewsletterSender::GMAIL_DAILY_LIMIT - 50) {
            $html .= '<p style="font-size:13px;margin:6px 0 0;color:#8a5a00">Gmail günde yaklaşık '.NewsletterSender::GMAIL_DAILY_LIMIT
                .' e-posta gönderebilir. Sınırı aşan kısım "gönderilemedi" olarak işaretlenir; ertesi gün "Gönderilemeyenleri yeniden dene" ile tamamlanır.</p>';
        }

        return $html.'<p style="font-size:12px;margin:6px 0 0;opacity:.7">Yalnızca e-postasını onaylamış ve ayrılmamış abonelere gider.</p>';
    }

    /** Kendi adresine deneme: abonelere gitmeden önce görünümü kontrol etmek için */
    public static function testAction(?\Closure $beforeSend = null): Action
    {
        return Action::make('test')->label('Kendime deneme gönder')->icon('heroicon-o-beaker')->color('gray')
            ->schema([TextInput::make('to')->label('Deneme e-postası gidecek adres')->email()->required()
                ->default(fn () => MailSettings::address() ?: auth()->user()?->email)])
            ->modalSubmitActionLabel('Gönder')
            ->action(function (Newsletter $record, array $data, Action $action) use ($beforeSend) {
                if ($beforeSend) {
                    $beforeSend();
                    $record->refresh();
                }
                if (! MailSettings::isConfigured()) {
                    Notification::make()->danger()->persistent()->title('Site e-postası ayarlanmamış')->body('Site ayarları → E-posta (Gmail) bölümünü doldurun.')->send();
                    $action->halt();
                }
                try {
                    MailSettings::apply();
                    Mail::to($data['to'])->send(new NewsletterMail($record));
                    Notification::make()->success()->title('Deneme gönderildi')->body($data['to'].' gelen kutusuna bakın.')->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->persistent()->title('Deneme gönderilemedi')->body(MailSettings::explain($e))->send();
                }
            });
    }

    /** Asıl gönderim: onay penceresinde kaç kişiye gideceği yazar */
    public static function sendAction(?\Closure $beforeSend = null): Action
    {
        return Action::make('send')->label('Gönder')->icon('heroicon-o-paper-airplane')->color('primary')
            ->visible(fn (Newsletter $record) => $record->isDraft())
            ->requiresConfirmation()
            ->modalHeading('Bülten gönderilsin mi?')
            ->modalDescription(fn (Newsletter $record) => 'Bu e-posta '.$record->audienceQuery()->count().' aboneye gönderilecek. Gönderim başladıktan sonra geri alınamaz.')
            ->modalSubmitActionLabel('Evet, gönder')
            ->action(function (Newsletter $record, Action $action) use ($beforeSend) {
                if ($beforeSend) {
                    $beforeSend();
                    $record->refresh();
                }
                if (! MailSettings::isVerified()) {
                    Notification::make()->danger()->persistent()->title('Site e-postası çalışmıyor')
                        ->body('Önce Site ayarları → E-posta (Gmail) bölümünden deneme maili başarıyla gönderilmeli.')->send();
                    $action->halt();
                }
                if (! $record->audienceQuery()->exists()) {
                    Notification::make()->warning()->title('Gönderilecek abone yok')->body('Seçtiğiniz grupta onaylı aktif abone bulunmuyor.')->send();
                    $action->halt();
                }
                $n = NewsletterSender::start($record);
                Notification::make()->success()->persistent()->title('Gönderim başladı')
                    ->body("{$n} aboneye birkaç saniye arayla gönderiliyor. İlerlemeyi bülten gönderimleri listesinden izleyebilirsiniz.")->send();
                $action->redirect(static::getUrl('view', ['record' => $record]));
            });
    }

    public static function retryAction(): Action
    {
        return Action::make('retry')->label('Gönderilemeyenleri yeniden dene')->icon('heroicon-o-arrow-path')->color('warning')
            ->visible(fn (Newsletter $record) => ! $record->isDraft() && $record->failed_count > 0 && $record->status !== 'sending')
            ->requiresConfirmation()
            ->modalDescription(fn (Newsletter $record) => $record->failed_count.' kişiye yeniden gönderilecek. Daha önce ulaşanlara tekrar gitmez.')
            ->action(function (Newsletter $record) {
                $n = NewsletterSender::retryFailed($record);
                Notification::make()->success()->title("{$n} kişiye yeniden gönderiliyor")->send();
            });
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')->label('Kopyasını oluştur')->icon('heroicon-o-document-duplicate')->color('gray')
            ->action(function (Newsletter $record, Action $action) {
                $copy = $record->replicate(['status', 'recipients_count', 'sent_count', 'failed_count', 'sent_at']);
                $copy->fill(['status' => 'draft', 'created_by' => auth()->id()])->save();
                $action->redirect(static::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletters::route('/'),
            'create' => CreateNewsletter::route('/create'),
            'edit' => EditNewsletter::route('/{record}/edit'),
            'view' => ViewNewsletter::route('/{record}'),
        ];
    }
}
