<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Support\MapLink;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** İletişim sayfası: adres, telefon, e-posta, saatler, harita, form konuları, form onay cümlesi, bülten başlığı. */
class ContactSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::CONTACT;

    protected static ?string $navigationLabel = 'İletişim sayfası';

    protected static ?string $title = 'İletişim sayfası';

    protected static ?string $slug = 'iletisim-sayfasi';

    protected ?string $subheading = 'İletişim sayfasındaki adres, telefon, e-posta, harita ve form; formun konuları ve onay cümlesi; alt bilgideki bülten başlığı ve menüdeki adı.';

    public static function route(): string
    {
        return 'contact';
    }

    protected static function settingKeys(): array
    {
        return ['contact.email' => null, 'contact.notify_email' => null, 'contact.phone' => null, 'contact.agent' => null, 'contact.map_url' => null,
            'contact.address' => null, 'contact.hours' => null, 'contact.response' => null, 'contact.intro' => null, 'contact.newsletter_heading' => null,
            'contact.topics' => [], 'legal.form_consent' => null];
    }

    protected function pageFields(): array
    {
        return [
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
                    $src = MapLink::embed($get('contact.map_url'), $get('contact.address.tr'));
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
                EmphasisInput::make("contact.newsletter_heading.{$l}")->label('Bülten başlığı')->placeholder('Yeni sayfalardan *haberdar* olun.'),
            ], 'contact'),
            Section::make('Form konuları')->description('Ziyaretçi konu seçer; her konu farklı e-postaya yönlendirilebilir.')->schema([
                Repeater::make('contact.topics')->hiddenLabel()->schema([
                    // konunun iç adı kişiye sorulmaz: yeni konuda Türkçe adından üretilir, eskilerde aynen kalır
                    // (gelen mesajlar bu ada bağlı olduğu için konu adı değişse de iç ad değişmez)
                    Hidden::make('key')->dehydrateStateUsing(fn (?string $state, Get $get) => filled($state)
                        ? $state
                        : (Str::slug((string) $get('label.tr'), '_', 'tr') ?: 'konu_'.Str::lower(Str::random(6)))),
                    TextInput::make('label.tr')->label('Konu')->required(),
                    TextInput::make('label.en')->label('İngilizcesi'),
                    TextInput::make('email')->label('Yönlendirilecek e-posta')->email(),
                ])->columns(3)->defaultItems(0)->addActionLabel('Konu ekle'),
            ]),
            Section::make('Formun onay cümlesi')->description('Formun gönder düğmesinin üstünde, KVKK metnine bağlantıyla görünür.')->schema([
                Localized::tabs(fn (string $l) => [
                    Textarea::make("legal.form_consent.{$l}")->label('Onay cümlesi')->rows(2),
                ], 'consent'),
            ]),
        ];
    }
}
