<?php

namespace App\Filament\Pages;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Models\Setting;
use App\Support\MailSettings;
use App\Support\Uploads;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Site ayarları: ad, görseller, iletişim, sosyal medya, SEO, görünüm, yasal metinler.
 * Her sekme settings tablosunda bir anahtar olarak saklanır.
 */
class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $navigationLabel = 'Site ayarları';

    protected static ?string $title = 'Site ayarları';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'ayarlar';

    /** Sekme adresleri (?tab=…): ilgili site bölümünün menü grubundan doğrudan açılır. */
    public const TAB_PORTRE = 'portre::data::tab';

    public const TAB_CONTACT = 'iletisim::data::tab';

    public const GROUPS = ['general', 'media', 'about', 'contact', 'social', 'footer', 'seo', 'appearance', 'legal'];

    public ?array $data = [];

    /**
     * Henüz hiç kaydedilmemiş anahtarların varsayılanları. Form dolu bir diziyle
     * doldurulunca alanların ->default() değeri uygulanmaz; eksik anahtar "kapalı"
     * görünüp öyle kaydedilirdi (ör. footer şeridi kendiliğinden kayboluyordu).
     */
    private const DEFAULTS = [
        'general' => ['site_name' => 'Yelda Cumalıoğlu', 'monogram' => 'YC', 'en_enabled' => true],
        'footer' => ['show_imprints' => true],
        'seo' => ['indexable' => true],
        'appearance' => ['default_theme' => 'auto', 'accent' => '#6E1A1F', 'gold' => '#A8864A', 'paper_texture' => true, 'animations' => true],
    ];

    public function mount(): void
    {
        $state = [];
        foreach (self::GROUPS as $g) {
            $state[$g] = (array) Setting::get($g, []);
            foreach (self::DEFAULTS[$g] ?? [] as $key => $value) {
                if (! isset($state[$g][$key])) {
                    $state[$g][$key] = $value;
                }
            }
        }
        // e-posta: şifre forma hiç gelmez (yalnızca yenisi yazılırsa kaydedilir)
        $state['mailcfg'] = ['address' => MailSettings::address(), 'from_name' => MailSettings::all()['from_name'] ?? null, 'password' => null];
        $this->form->fill($state);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('settings')->vertical()->persistTabInQueryString()->tabs([
                Tab::make('Genel')->icon('heroicon-o-identification')->schema([
                    Grid::make(2)->schema([
                        TextInput::make('general.site_name')->label('Site adı')->required()->default('Yelda Cumalıoğlu'),
                        TextInput::make('general.monogram')->label('Monogram')->maxLength(3)->default('YC'),
                    ]),
                    Localized::tabs(fn (string $l) => [
                        TextInput::make("general.tagline.{$l}")->label('Kısa tanım')->placeholder('Yayıncı · Yazar'),
                    ], 'general'),
                    Toggle::make('general.en_enabled')->label('İngilizce sürüm açık')->default(true),
                ]),
                Tab::make('Görseller')->icon('heroicon-o-photo')->schema([
                    Grid::make(3)->schema([
                        FileUpload::make('media.portrait')->label('Ana portre')->image()->imageEditor()->disk('public')->directory('site'),
                        FileUpload::make('media.signature')->label('İmza (şeffaf PNG / SVG)')->disk('public')->directory('site')
                            ->acceptedFileTypes(['image/png', 'image/svg+xml', 'image/webp'])->hint('PNG, SVG, WEBP · en fazla '.Uploads::mb(Uploads::IMAGE_KB)),
                        FileUpload::make('media.favicon')->label('Site ikonu (512×512)')->image()->disk('public')->directory('site'),
                        FileUpload::make('media.og_image')->label('Varsayılan paylaşım görseli (1200×630)')->image()->disk('public')->directory('site'),
                    ]),
                ]),
                Tab::make('Portre')->icon('heroicon-o-book-open')->schema([
                    Grid::make(3)->schema([
                        FileUpload::make('media.portrait_alt')->label('Portre sayfası fotoğrafı')->image()->imageEditor()->disk('public')->directory('site')
                            ->helperText('Sayfanın girişinde, sağda paspartulu baskı olarak görünür. Boşsa ana portre kullanılır.'),
                        Grid::make(1)->schema([
                            Localized::tabs(fn (string $l) => [
                                Textarea::make("about.intro.{$l}")->label('Giriş paragrafı')->rows(4)->maxLength(600)
                                    ->placeholder('Bir yayıncının, bir yazarın ve bir kurucunun aynı hayatta buluştuğu yol…'),
                                TextInput::make("about.portrait_caption.{$l}")->label('Portre açıklaması')->maxLength(80)->placeholder('İstanbul, 2024'),
                                TextInput::make("about.closing.{$l}")->label('Kapanış cümlesi')->maxLength(160)
                                    ->placeholder('Hikâye *sürüyor*.')->helperText('*kelime* vurgulu (italik, renkli) görünür.'),
                            ], 'about'),
                        ])->columnSpan(2),
                    ]),
                    Section::make('Kısaca: kısa biyografi')
                        ->description('Portre sayfasının başında, bölümlerden önce görünür. Eski "Basın kiti" adresi buraya yönlenir.')
                        ->schema([
                            Localized::tabs(fn (string $l) => [
                                Textarea::make("about.bio.{$l}")->label('Kısa biyografi')->rows(6)->maxLength(1200)
                                    ->helperText('4–5 cümle, üçüncü tekil şahıs. Bölümlerin özeti değil, gazetecinin alıntılayacağı metin.'),
                            ], 'about-bio'),
                            Repeater::make('about.facts')->label('Künye satırları')
                                ->helperText('Biyografinin yanındaki künye kartında listelenir. Yayınevi ve kitap sayıları ayrıca kendiliğinden eklenir.')
                                ->schema([
                                    TextInput::make('label.tr')->label('Başlık')->required()->maxLength(40),
                                    TextInput::make('value.tr')->label('Bilgi')->required()->maxLength(120),
                                    TextInput::make('label.en')->label('Başlık (EN)')->maxLength(40),
                                    TextInput::make('value.en')->label('Bilgi (EN)')->maxLength(120),
                                ])->columns(4)->defaultItems(0)->reorderable()->addActionLabel('Satır ekle')
                                ->itemLabel(fn (array $state) => $state['label']['tr'] ?? null),
                            Repeater::make('media.presskit')->label('Basın dosyaları')
                                ->helperText('Yüklenirse kısa biyografinin altında indirilebilir olarak listelenir; boşsa hiç görünmez.')
                                ->schema([
                                    TextInput::make('title.tr')->label('Dosya adı')->required(),
                                    TextInput::make('title.en')->label('İngilizcesi'),
                                    FileUpload::make('file')->label('Dosya')->disk('public')->directory('presskit')->required()
                                        // herkese açık klasöre yalnızca belge/görsel; tür bazlı sınır
                                        ->acceptedFileTypes(Uploads::PRESSKIT_TYPES)->maxSize(Uploads::DOCUMENT_KB)->rule(Uploads::perTypeRule())
                                        ->hint(Uploads::presskitHint())
                                        // okunur ad korunur, aynı adlı iki dosya birbirinin üzerine yazmaz
                                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file) => (Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'dosya').'-'.Str::lower(Str::random(5)).'.'.$file->guessExtension()),
                                ])->columns(3)->defaultItems(0)->addActionLabel('Dosya ekle'),
                        ]),
                ]),
                Tab::make('İletişim')->icon('heroicon-o-envelope')->schema([
                    Grid::make(2)->schema([
                        TextInput::make('contact.email')->label('Görünen e-posta')->email(),
                        TextInput::make('contact.notify_email')->label('Form bildirimlerinin gideceği e-posta')->email(),
                        TextInput::make('contact.phone')->label('Telefon')->tel()->placeholder('+90 212 000 00 00'),
                        TextInput::make('contact.agent')->label('Basın sorumlusu / temsilci'),
                    ]),
                    Section::make('Harita')->description('İletişim sayfasında adresin yanında gösterilir.')->schema([
                        TextInput::make('contact.map_url')->label('Google Haritalar bağlantısı')
                            ->placeholder('https://maps.app.goo.gl/…')
                            ->helperText('Google Haritalar’da konumu açın → Paylaş → "Bağlantıyı kopyala" ve buraya yapıştırın. "Harita yerleştir" kodu da kabul edilir. Boş bırakılırsa aşağıdaki adres haritada aranır.')
                            ->live(onBlur: true),
                        Html::make(function ($get) {
                                $src = \App\Support\MapLink::embed($get('contact.map_url'), $get('contact.address.tr'));
                                if (! $src) {
                                    return filled($get('contact.map_url'))
                                        ? new HtmlString('<p style="font-size:13px;color:#b3261e">Bu bağlantıdan konum okunamadı. Google Haritalar bağlantısı olduğundan emin olun.</p>')
                                        : new HtmlString('<p style="font-size:13px;opacity:.6">Bağlantı ya da adres girildiğinde harita önizlemesi burada görünür.</p>');
                                }

                                return new HtmlString('<iframe src="'.e($src).'" style="width:100%;height:280px;border:0;border-radius:6px" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>');
                            }),
                    ]),
                    Localized::tabs(fn (string $l) => [
                        Textarea::make("contact.address.{$l}")->label('Adres')->rows(2)->live(onBlur: true),
                        Textarea::make("contact.hours.{$l}")->label('Görüşme saatleri (isteğe bağlı)')->rows(2)->placeholder('Hafta içi 10.00 – 18.00'),
                        TextInput::make("contact.response.{$l}")->label('Yanıt notu (isteğe bağlı)')->placeholder('Mesajlar genellikle iki iş günü içinde yanıtlanır.'),
                        Textarea::make("contact.intro.{$l}")->label('İletişim sayfası giriş metni')->rows(3),
                        TextInput::make("contact.newsletter_heading.{$l}")->label('Bülten başlığı')->placeholder('Yeni sayfalardan *haberdar* olun.'),
                    ], 'contact'),
                    Section::make('Form konuları')->description('Ziyaretçi konu seçer; her konu farklı e-postaya yönlendirilebilir.')->schema([
                        Repeater::make('contact.topics')->hiddenLabel()->schema([
                            TextInput::make('key')->label('Kod')->required()->alphaDash(),
                            TextInput::make('label.tr')->label('Konu')->required(),
                            TextInput::make('label.en')->label('İngilizcesi'),
                            TextInput::make('email')->label('Yönlendirilecek e-posta')->email(),
                        ])->columns(4)->defaultItems(0)->addActionLabel('Konu ekle'),
                    ]),
                ]),
                Tab::make('Sosyal medya')->icon('heroicon-o-share')->schema([
                    Repeater::make('social.accounts')->hiddenLabel()->schema([
                        Select::make('platform')->label('Platform')->options(\App\Filament\Resources\Imprints\ImprintResource::platforms())->required(),
                        TextInput::make('label')->label('Görünen ad')->placeholder('Instagram'),
                        TextInput::make('handle')->label('Kullanıcı adı')->placeholder('@yeldac7')->helperText('Boş bırakılırsa adresten üretilir.'),
                        TextInput::make('url')->label('Adres')->url()->required(),
                    ])->columns(4)->reorderable()->defaultItems(0)->addActionLabel('Hesap ekle'),
                ]),
                Tab::make('Alt bilgi')->icon('heroicon-o-bars-3-bottom-left')->schema([
                    Localized::tabs(fn (string $l) => [
                        TextInput::make("footer.motto.{$l}")->label('Kapanış cümlesi')
                            ->placeholder('Kitaplarla geçen bir ömrün *açık* defteri.')->helperText('*kelime* vurgulu (italik, renkli) görünür.'),
                        TextInput::make("footer.seal.{$l}")->label('Mühür yazısı (dairesel)')->placeholder('YELDA CUMALIOĞLU KİTAPLIĞINDAN · İSTANBUL · '),
                        TextInput::make("footer.imprints_label.{$l}")->label('Yayınevleri şeridi başlığı')->placeholder('Destek Medya Grubu yayınevleri'),
                    ], 'footer'),
                    Toggle::make('footer.show_imprints')->label('Yayınevleri şeridini göster')->default(true),
                ]),
                Tab::make('SEO ve analiz')->icon('heroicon-o-magnifying-glass')->schema([
                    Localized::tabs(fn (string $l) => [
                        TextInput::make("seo.title.{$l}")->label('Varsayılan başlık')->maxLength(70),
                        Textarea::make("seo.description.{$l}")->label('Varsayılan açıklama')->rows(2)->maxLength(170),
                    ], 'seo'),
                    Grid::make(2)->schema([
                        TextInput::make('seo.ga_id')->label('Google Analytics ölçüm kimliği')->placeholder('G-XXXXXXX')
                            ->helperText('Yalnızca ziyaretçi çerez onayı verirse yüklenir.'),
                        TextInput::make('seo.google_verification')->label('Google Search Console doğrulama kodu'),
                        Toggle::make('seo.indexable')->label('Arama motorları siteyi dizine eklesin')->default(true),
                    ]),
                ]),
                Tab::make('Görünüm')->icon('heroicon-o-swatch')->schema([
                    Grid::make(3)->schema([
                        Select::make('appearance.default_theme')->label('Varsayılan tema')
                            ->options(['auto' => 'Ziyaretçinin cihazına göre', 'light' => 'Gündüz (kâğıt)', 'dark' => 'Gece (kütüphane)'])->default('auto'),
                        ColorPicker::make('appearance.accent')->label('Vurgu rengi (gündüz)')->default('#6E1A1F'),
                        ColorPicker::make('appearance.gold')->label('Varak rengi')->default('#A8864A'),
                        Toggle::make('appearance.paper_texture')->label('Kâğıt dokusu')->default(true),
                        Toggle::make('appearance.animations')->label('Animasyonlar')->default(true),
                    ]),
                ]),
                Tab::make('E-posta (Gmail)')->icon('heroicon-o-paper-airplane')
                    ->visible(fn () => static::canManageMail())
                    ->schema([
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
                    ]),
                Tab::make('Yasal metinler')->icon('heroicon-o-scale')->schema([
                    Localized::tabs(fn (string $l) => [
                        RichEditor::make("legal.privacy.{$l}")->label('KVKK aydınlatma metni'),
                        RichEditor::make("legal.cookies.{$l}")->label('Çerez politikası'),
                        Textarea::make("legal.cookie_banner.{$l}")->label('Çerez bildirimi kısa metni')->rows(2),
                        Textarea::make("legal.form_consent.{$l}")->label('Form onay cümlesi')->rows(2),
                    ], 'legal'),
                ]),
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
        $state = $this->form->getState();
        foreach (self::GROUPS as $g) {
            Setting::put($g, $state[$g] ?? []);
        }
        Artisan::call('view:clear');

        Notification::make()->title('Ayarlar kaydedildi')->success()->send();

        if (static::canManageMail()) {
            $this->saveMail();
        }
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
                ."Bundan sonra panele girişte e-posta adresinize 6 haneli bir doğrulama kodu gönderilecek; kodu girdiğiniz tarayıcı 30 gün hatırlanır. "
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

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['super-admin', 'editor']);
    }

    /** Belirli bir sekmeyi açan adres. */
    public static function tabUrl(string $tab): string
    {
        return static::getUrl(['tab' => $tab]);
    }

    /**
     * Ayarlar tek sayfada kalır; ama Portre ve İletişim metinleri kendi site bölümlerinin
     * menü grubundan da açılır (kimse onları "Site ayarları" içinde aramaz).
     */
    public static function getNavigationItems(): array
    {
        $here = fn (): bool => request()->routeIs(static::getNavigationItemActiveRoutePattern());
        $tab = fn (): ?string => request()->query('tab');

        return [
            ...array_map(
                fn (NavigationItem $item) => $item->isActiveWhen(fn () => $here() && ! in_array($tab(), [self::TAB_PORTRE, self::TAB_CONTACT], true)),
                parent::getNavigationItems(),
            ),
            NavigationItem::make('Portre metinleri')
                ->group(Nav::PORTRE)->sort(1)->icon('heroicon-o-book-open')
                ->url(fn () => static::tabUrl(self::TAB_PORTRE))
                ->isActiveWhen(fn () => $here() && $tab() === self::TAB_PORTRE),
            NavigationItem::make('İletişim bilgileri')
                ->group(Nav::CONTACT)->sort(3)->icon('heroicon-o-envelope')
                ->url(fn () => static::tabUrl(self::TAB_CONTACT))
                ->isActiveWhen(fn () => $here() && $tab() === self::TAB_CONTACT),
        ];
    }
}
