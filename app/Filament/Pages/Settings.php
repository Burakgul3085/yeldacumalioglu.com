<?php

namespace App\Filament\Pages;

use App\Filament\Support\Nav;
use App\Support\MailSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;

/**
 * Site e-postası (Gmail): iletişim formu, bülten, şifre sıfırlama ve panel giriş kodu bu adresten gider.
 * Yalnızca süper yönetici görür. (Diğer ayarlar kendi ekranlarında: Site kimliği, Alt bilgi ve sosyal medya,
 * Yasal metinler, Görünüm, SEO ve analiz; bölümlere ait olanlar "… sayfası" ekranlarında.)
 */
class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $navigationLabel = 'E-posta (Gmail)';

    protected static ?string $title = 'E-posta (Gmail)';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'e-posta';

    protected ?string $subheading = 'Site e-postaları bu Gmail adresinden gider: iletişim formu bildirimleri, yanıtlar, bülten, şifre sıfırlama ve panel giriş kodu.';

    public ?array $data = [];

    public function mount(): void
    {
        // şifre forma hiç gelmez (yalnızca yenisi yazılırsa kaydedilir)
        $this->form->fill(['mailcfg' => ['address' => MailSettings::address(), 'from_name' => MailSettings::all()['from_name'] ?? null, 'password' => null]]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Html::make(fn () => new HtmlString(static::mailStatusHtml())),
            Grid::make(2)->schema([
                TextInput::make('mailcfg.address')->label('Gmail adresi')->email()->maxLength(160)
                    ->placeholder('ornek@gmail.com')->autocomplete('off')
                    ->helperText('Site e-postaları bu adresten gider; panel giriş kodları da bu adresten gönderilir.'),
                TextInput::make('mailcfg.from_name')->label('Görünen ad')->maxLength(80)
                    ->placeholder(MailSettings::DEFAULT_NAME)
                    ->helperText('Gelen kutusunda gönderen olarak görünen ad.'),
                TextInput::make('mailcfg.password')->label('Uygulama şifresi (16 haneli)')
                    ->password()->revealable()->autocomplete('new-password')->maxLength(40)
                    ->placeholder(fn () => MailSettings::password() ? '•••• •••• •••• ••••  (kayıtlı — değiştirmek için yenisini yazın)' : 'abcd efgh ijkl mnop')
                    ->helperText('Normal Gmail şifreniz değil. Kaydedildikten sonra güvenlik için bir daha gösterilmez.'),
                Actions::make([
                    Action::make('testMail')->label('Kaydet ve deneme maili gönder')->icon('heroicon-o-paper-airplane')
                        ->action(fn () => $this->saveMail(forceTest: true)),
                ]),
            ]),
            Section::make('16 haneli uygulama şifresi nasıl alınır?')->collapsible()->collapsed()->schema([
                Html::make(new HtmlString('<ol style="margin:0;padding-left:20px;line-height:1.9;font-size:14px">'
                    .'<li>Gmail hesabınızla <b>myaccount.google.com</b> adresini açın → <b>Güvenlik</b>.</li>'
                    .'<li><b>2 Adımlı Doğrulama</b> açık değilse açın (uygulama şifresi için gereklidir).</li>'
                    .'<li>Üstteki arama kutusuna <b>Uygulama şifreleri</b> yazın ve açın.</li>'
                    .'<li>Uygulama adı olarak ör. <b>Web sitesi</b> yazın → <b>Oluştur</b>.</li>'
                    .'<li>Görünen 16 harfli şifreyi (boşluklu ya da boşluksuz) yukarıdaki alana yapıştırın → <b>Kaydet ve deneme maili gönder</b>.</li>'
                    .'</ol><p style="margin:10px 0 0;font-size:13px;opacity:.75">Deneme maili gelen kutunuza ulaştığında panel girişinde e-posta kodu kendiliğinden açılır.</p>')),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Kaydet')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $this->saveMail();
        Notification::make()->title('Kaydedildi')->success()->send();
    }

    /** E-posta şifresini yalnızca süper yönetici görür ve değiştirir */
    public static function canManageMail(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /**
     * E-posta ayarlarını kaydeder. Adres ya da şifre değiştiyse (veya düğmeyle istendiyse) kendi adresine
     * deneme maili gönderir: başarılı olursa panel girişinde e-posta kodu açılır, olmazsa kapalı kalır
     * (yanlış şifre yüzünden kimse panelin dışında kalmaz).
     */
    public function saveMail(bool $forceTest = false): void
    {
        abort_unless(static::canManageMail(), 403);
        $in = (array) ($this->data['mailcfg'] ?? []);
        $address = trim((string) ($in['address'] ?? '')) ?: null;
        $fromName = trim((string) ($in['from_name'] ?? '')) ?: null;
        $password = MailSettings::normalizePassword($in['password'] ?? '');

        $v = Validator::make(['address' => $address, 'password' => $password], [
            'address' => ['nullable', 'email:rfc', 'max:160'],
            'password' => ['nullable', 'regex:/^[A-Za-z]{16}$/'],
        ], [
            'address.email' => 'Geçerli bir Gmail adresi yazın.',
            'password.regex' => 'Uygulama şifresi 16 harften oluşur (Google’ın verdiği "abcd efgh ijkl mnop" biçimi). Normal Gmail şifrenizi değil, uygulama şifresini girin.',
        ]);
        if ($v->fails()) {
            Notification::make()->danger()->persistent()->title('E-posta ayarları kaydedilmedi')->body($v->errors()->first())->send();

            return;
        }

        $snapshot = fn () => [MailSettings::address(), MailSettings::password(), MailSettings::all()['from_name'] ?? null];
        $before = $snapshot();
        MailSettings::store($address, $fromName, $password);
        $this->data['mailcfg']['password'] = null;
        $changed = $before !== $snapshot();

        if ($address && ! MailSettings::password()) {
            Notification::make()->warning()->persistent()->title('Uygulama şifresi eksik')
                ->body('E-posta gönderebilmek için 16 haneli uygulama şifresini de girin.')->send();

            return;
        }
        if (! MailSettings::isConfigured() || (! $forceTest && ! $changed)) {
            return;
        }

        MailSettings::apply();
        $to = MailSettings::address();
        try {
            Mail::raw(
                "Merhaba,\n\nBu e-posta sitenizin yönetim panelinden gönderilen bir denemedir. Ulaştıysa site e-postası çalışıyor demektir.\n\n"
                .'Bundan sonra panele girişte e-posta adresinize 6 haneli bir doğrulama kodu gönderilecek; kodu girdiğiniz tarayıcı 30 gün hatırlanır. '
                ."İletişim formu bildirimleri, şifre sıfırlama ve yedekleme uyarıları da bu adresten gönderilir.\n\n".MailSettings::fromName(),
                fn ($m) => $m->to($to)->subject('Site e-postası çalışıyor'),
            );
            MailSettings::markVerified();
            Notification::make()->success()->persistent()->title('Deneme maili gönderildi')
                ->body("{$to} gelen kutusuna bakın. E-posta çalışıyor: panel girişinde artık e-postaya doğrulama kodu gönderilecek (kodu girdiğiniz tarayıcı 30 gün hatırlanır).")
                ->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->danger()->persistent()->title('Deneme maili gönderilemedi')
                ->body(MailSettings::explain($e).' Bu sorun çözülene kadar panel girişinde e-posta kodu kapalı kalır.')->send();
        }
    }

    protected static function mailStatusHtml(): string
    {
        [$color, $bg, $title, $text] = match (true) {
            MailSettings::loginCodeEnabled() => ['#1f6f43', 'rgba(31,111,67,.08)', 'E-posta çalışıyor',
                'Site e-postaları '.e(MailSettings::address()).' adresinden gidiyor. Panel girişinde e-postaya 6 haneli kod gönderiliyor; kodu girilen tarayıcı 30 gün hatırlanır.'],
            MailSettings::isVerified() => ['#8a5a00', 'rgba(168,134,74,.12)', 'E-posta çalışıyor, giriş kodu kapalı',
                'Giriş kodu sunucudan geçici olarak kapatılmış. Yeniden açmak için sunucuda: php artisan panel:giris-kodu ac'],
            MailSettings::isConfigured() => ['#8a5a00', 'rgba(168,134,74,.12)', 'Henüz denenmedi',
                'Ayarlar kayıtlı ama deneme maili başarıyla gönderilmedi. "Kaydet ve deneme maili gönder" düğmesine basın; başarılı olunca giriş kodu açılır.'],
            default => ['#6b6257', 'rgba(23,19,15,.05)', 'E-posta ayarlanmadı',
                'Gmail adresinizi ve 16 haneli uygulama şifrenizi girin. Ayarlanana kadar site e-posta gönderemez ve panel girişinde kod istenmez.'],
        };

        return '<div style="border-left:3px solid '.$color.';background:'.$bg.';padding:12px 16px;border-radius:6px">'
            .'<b style="color:'.$color.'">'.$title.'</b><div style="font-size:14px;margin-top:4px">'.$text.'</div></div>';
    }

    /** Gmail şifresi ve giriş kodu ayarı: yalnızca süper yönetici */
    public static function canAccess(): bool
    {
        return static::canManageMail();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canManageMail();
    }
}
