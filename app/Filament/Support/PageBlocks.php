<?php

namespace App\Filament\Support;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Forms\TextListInput;
use App\Filament\Pages\Sections\SectionPage;
use App\Models\Quote;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Sayfa oluşturucu blokları. Her blok ön yüzde resources/views/blocks/{tip}.blade.php ile çizilir.
 * Başlıklarda "Vurgula" ile seçilen kelime italik ve vurgu renginde görünür (veride *yıldız* olarak saklanır).
 */
class PageBlocks
{
    public static function make(string $name = 'blocks'): Builder
    {
        return Builder::make($name)
            ->label('Sayfa blokları')
            ->blocks([
                static::hero(),
                static::ribbon(),
                static::stats(),
                static::shelf(),
                static::timeline(),
                static::quotes(),
                static::writings(),
                static::archive(),
                static::press(),
                static::events(),
                static::text(),
                static::image(),
                static::cta(),
            ])
            ->blockNumbers(false)
            ->collapsible()
            ->collapsed()
            ->cloneable()
            ->reorderableWithButtons()
            ->addActionLabel('Blok ekle')
            ->blockPreviews(false)
            ->columnSpanFull();
    }

    /**
     * Ana sayfa düzenleyicisinde bölüm bloklarının başındaki not: aynı ayarlar bölümün kendi
     * "… sayfası" ekranında da (orada bölümün başlığı, menüdeki adı ve listeleriyle birlikte) durur.
     */
    protected static function managedIn(string $type): Html
    {
        return Html::make(function () use ($type) {
            $page = SectionPage::forHomeBlock($type);
            if (! $page || ! $page::canAccess()) {
                return null;
            }

            return new HtmlString('<p style="margin:0;font-size:13px;color:#6b6257">Bu bölüm, sitedeki sayfasıyla birlikte <a href="'.e($page::getUrl()).'" wire:navigate style="color:#6E1A1F;font-weight:600;text-decoration:underline">'.e($page::getNavigationLabel()).'</a> ekranından da düzenlenebilir.</p>');
        })->columnSpanFull();
    }

    /** Her bloğun en altındaki ortak ayarlar */
    protected static function common(bool $numbered = true): Section
    {
        return Section::make('Blok ayarları')->collapsed()->compact()->schema([
            Grid::make(3)->schema([
                Toggle::make('hidden')->label('Bu bloğu gizle'),
                Toggle::make('numbered')->label('Bölüm numarası göster (§ I)')->default($numbered),
                TextInput::make('anchor')->label('Bölümün kısa adı (isteğe bağlı)')
                    ->helperText('Menüden doğrudan bu bölüme inmek için. Ör. yayınevleri — boşluk ve Türkçe harfler otomatik düzeltilir.')
                    ->dehydrateStateUsing(fn (?string $state) => Str::slug((string) $state, '-', 'tr') ?: null),
            ]),
        ]);
    }

    protected static function heading(string $default = ''): Tabs
    {
        return Localized::tabs(fn (string $l) => [
            EmphasisInput::make("heading.{$l}")->label('Bölüm başlığı')->placeholder('Kitapların doğduğu *evler*'),
        ], 'heading');
    }

    protected static function button(): Tabs
    {
        return Localized::tabs(fn (string $l) => [
            TextInput::make("button.{$l}")->label('Bağlantı yazısı')->helperText('Boş bırakılırsa bağlantı gösterilmez.'),
        ], 'button');
    }

    public static function hero(): Block
    {
        return Block::make('hero')->label('Karşılama (hero)')->icon('heroicon-o-sparkles')->schema([
            Localized::tabs(fn (string $l, bool $d) => [
                Grid::make(2)->schema([
                    TextInput::make("eyebrow_left.{$l}")->label('Sol üst künye')->placeholder('Kitaplık · No. 01'),
                    TextInput::make("eyebrow_right.{$l}")->label('Sağ üst künye')->placeholder("İstanbul · 2006'dan beri"),
                    TextInput::make("line_1.{$l}")->label('Büyük başlık — 1. satır')->required($d),
                    TextInput::make("line_2.{$l}")->label('Büyük başlık — 2. satır (italik)'),
                ]),
                TextListInput::make("roles.{$l}", ', ')->label('Unvanlar')->helperText('Her unvanı yazıp Enter’a basın; sırasını sürükleyerek değiştirin. Ör. Yayıncı, Yazar'),
                TextInput::make("stamp.{$l}")->label('Dönen mühür yazısı')->placeholder('KİTAPLA BÜYÜYEN BİR HAYAT · 2006')
                    ->helperText('Fotoğrafın köşesindeki dönen mühürde yazılır; sonuna ayraç koymanıza gerek yok.'),
            ], 'hero'),
            Grid::make(2)->schema([
                Select::make('quote_id')->label('Öne çıkan söz')->options(fn () => Quote::query()->orderBy('sort')->get()->mapWithKeys(fn ($q) => [$q->id => str($q->t('text'))->limit(80)]))->searchable(),
                TextInput::make('stamp_letters')->label('Mühür ortası')->default('yc')->maxLength(4),
            ]),
            Repeater::make('photos')->label('Portre fotoğrafları')
                ->helperText('İstediğiniz kadar fotoğraf ekleyin; tutamaktan sürükleyerek sıralayın, ilk fotoğraf açılışta görünür. Her fotoğraf kendi oranında, kırpılmadan, bir sanat baskısı gibi gösterilir. En iyi sonuç için dikey (3:4 veya 4:5) ve en az 1600 piksel yüksekliğinde fotoğraf önerilir. Kırpmak isterseniz fotoğraftaki kalem simgesiyle hazır oranlardan birini seçebilirsiniz (isteğe bağlı). Açıklama ve yıl boş bırakılabilir; doluysa fotoğrafın alt kenarında küçük harflerle yazılır.')
                ->schema([
                    FileUpload::make('image')->label('Fotoğraf')->required()
                        ->image()->imageEditor()->imageEditorAspectRatioOptions([null, '4:5', '3:4', '2:3', '1:1'])
                        ->imageResizeMode('contain')->imageResizeTargetWidth('2400')->imageResizeTargetHeight('2400')->imageResizeUpscale(false)
                        ->disk('public')->directory('pages'),
                    Grid::make(3)->schema([
                        TextInput::make('caption.tr')->label('Açıklama (TR)')->placeholder('Destek Yayınları ofisi, İstanbul')->maxLength(70),
                        TextInput::make('caption.en')->label('Açıklama (EN)')->placeholder('Destek Publishing, Istanbul')->maxLength(70),
                        TextInput::make('year')->label('Yıl / tarih')->placeholder('2024')->maxLength(12),
                    ]),
                ])
                ->itemLabel(fn (array $state): string => filled($state['caption']['tr'] ?? null) ? (string) $state['caption']['tr'] : 'Fotoğraf')
                ->grid(2)->collapsible()->reorderable()->reorderableWithButtons()->maxItems(20)->defaultItems(0)
                ->addActionLabel('Fotoğraf ekle'),
            Select::make('interval')->label('Fotoğraf geçiş süresi')->options([4 => '4 saniye', 5 => '5 saniye', 6 => '6 saniye', 8 => '8 saniye', 10 => '10 saniye'])->default(5)->selectablePlaceholder(false),
            static::common(false),
        ]);
    }

    public static function ribbon(): Block
    {
        return Block::make('ribbon')->label('Kayan yayınevi şeridi')->icon('heroicon-o-arrows-right-left')->schema([
            Select::make('source')->label('İçerik')->options(['imprints' => 'Aktif yayınevleri (otomatik)', 'custom' => 'Kendi yazdıklarım'])->default('imprints')->live(),
            Repeater::make('items')->label('Öğeler')->visible(fn ($get) => $get('source') === 'custom')
                ->schema([TextInput::make('text')->label('Metin')->required()])->simple(TextInput::make('text')->required()),
            Grid::make(2)->visible(fn ($get) => $get('source') !== 'custom')->schema([
                Select::make('display')->label('Görünüm')->options(['logo' => 'Logo', 'name' => 'İsim', 'both' => 'Logo + isim'])->default('logo')
                    ->helperText('Logosu olmayan yayınevi ismiyle görünür.'),
                Select::make('speed')->label('Akış hızı')->options(['slow' => 'Yavaş', 'normal' => 'Normal', 'fast' => 'Hızlı'])->default('normal'),
            ]),
            static::common(false),
        ]);
    }

    public static function stats(): Block
    {
        return Block::make('stats')->label('Künye / sayılar')->icon('heroicon-o-hashtag')->schema([
            static::heading(),
            Repeater::make('items')->label('Sayılar')->schema([
                Grid::make(4)->schema([
                    TextInput::make('value')->label('Sayı')->numeric()->required(),
                    TextInput::make('suffix')->label('Son ek')->placeholder('mn, +, %'),
                    Toggle::make('plain')->label('Sayaç animasyonu yok (yıl vb.)')->inline(false),
                    Toggle::make('plus')->label('Sonuna + ekle')->inline(false),
                ]),
                Localized::tabs(fn (string $l) => [
                    TextInput::make("label.{$l}")->label('Etiket')->placeholder('Kuruluş, Başlık, Marka…')->helperText('Sayının üstünde küçük harflerle görünür (isteğe bağlı)'),
                    TextInput::make("text.{$l}")->label('Açıklama'),
                ], 'stat'),
            ])->collapsible()->itemLabel(fn (array $state) => ($state['value'] ?? '').' '.($state['suffix'] ?? ''))->maxItems(6),
            Localized::tabs(fn (string $l) => [
                TextInput::make("note.{$l}")->label('Künye satırı')->placeholder('Destek Medya Grubu · İstanbul · MMVI')->helperText('Sayıların altında ortalı, ince bir imza satırı (isteğe bağlı)'),
            ], 'stat-note'),
            static::common(),
        ]);
    }

    public static function shelf(): Block
    {
        return Block::make('shelf')->label('Kitap rafı (yayınevleri)')->icon('heroicon-o-book-open')->schema([static::managedIn('shelf'), ...static::shelfFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function shelfFields(): array
    {
        return [
            static::heading(),
            static::button(),
            static::common(),
        ];
    }

    public static function timeline(): Block
    {
        return Block::make('timeline')->label('Portre / zaman tüneli')->icon('heroicon-o-clock')->schema([static::managedIn('timeline'), ...static::timelineFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function timelineFields(): array
    {
        return [
            static::heading(),
            TextInput::make('limit')->label('Gösterilecek bölüm sayısı')->numeric()->default(5),
            static::button(),
            static::common(),
        ];
    }

    public static function quotes(): Block
    {
        return Block::make('quotes')->label('Büyük alıntı (dönen sözler)')->icon('heroicon-o-chat-bubble-bottom-center-text')->schema([static::managedIn('quotes'), ...static::quotesFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function quotesFields(): array
    {
        return [
            Select::make('quote_ids')->label('Sözler')->multiple()->helperText('Boş bırakılırsa tüm aktif sözler döner.')
                ->options(fn () => Quote::query()->orderBy('sort')->get()->mapWithKeys(fn ($q) => [$q->id => str($q->t('text'))->limit(80)])),
            TextInput::make('interval')->label('Geçiş süresi (saniye)')->numeric()->default(7),
            Grid::make(2)->schema([
                Toggle::make('lamp')->label('Ayaklı abajur')->helperText('Işığı söze düşen lamba; ziyaretçi ipini çekip söndürebilir.')->default(true),
                Select::make('lamp_side')->label('Abajurun yeri')->options(['left' => 'Solda', 'right' => 'Sağda'])->default('left'),
            ]),
            static::common(false),
        ];
    }

    public static function writings(): Block
    {
        return Block::make('writings')->label('Kalemimden (kitaplar + yazılar)')->icon('heroicon-o-pencil')->schema([static::managedIn('writings'), ...static::writingsFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function writingsFields(): array
    {
        return [
            static::heading(),
            Grid::make(2)->schema([
                Toggle::make('show_books')->label('Kendi kitaplarını göster')->default(true),
                TextInput::make('posts')->label('Gösterilecek yazı sayısı')->numeric()->default(3),
            ]),
            Section::make('Yazarın notu ve imza')->description('Yazı yokken kitapların altında görünür. İmza: Site geneli › Site kimliği.')->compact()->collapsed()->schema([
                Toggle::make('signature')->label('İmzayı göster')->default(true),
                Localized::tabs(fn (string $l) => [
                    EmphasisInput::make("note.{$l}")->label('Not (isteğe bağlı)')->multiline()->helperText('Kısa bir cümle ya da paragraf.'),
                    TextInput::make("note_caption.{$l}")->label('İmzanın altındaki yazı')->placeholder($l === 'tr' ? 'Yazarın kaleminden' : "From the author's pen"),
                ], 'note'),
            ]),
            static::button(),
            static::common(),
        ];
    }

    public static function archive(): Block
    {
        return Block::make('archive')->label('Arşivden')->icon('heroicon-o-archive-box')->schema([static::managedIn('archive'), ...static::archiveFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function archiveFields(): array
    {
        return [
            static::heading(),
            TextInput::make('limit')->label('Öğe sayısı')->numeric()->default(3),
            static::button(),
            static::common(),
        ];
    }

    public static function press(): Block
    {
        return Block::make('press')->label('Basında')->icon('heroicon-o-newspaper')->schema([static::managedIn('press'), ...static::pressFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function pressFields(): array
    {
        return [
            static::heading(),
            TextInput::make('limit')->label('Öğe sayısı')->numeric()->default(4),
            static::button(),
            static::common(),
        ];
    }

    public static function events(): Block
    {
        return Block::make('events')->label('Etkinlikler')->icon('heroicon-o-calendar-days')->schema([static::managedIn('events'), ...static::eventsFields()]);
    }

    /** Bloğun alanları: ana sayfa düzenleyicisinde ve bölümün kendi sayfa ekranında aynısı kullanılır. */
    public static function eventsFields(): array
    {
        return [
            static::heading(),
            TextInput::make('limit')->label('Öğe sayısı')->numeric()->default(3),
            static::button(),
            static::common(),
        ];
    }

    public static function people(): Block
    {
        return Block::make('people')->label('Keşfedilen yazarlar')->icon('heroicon-o-user-group')->schema([
            static::heading(),
            Localized::textarea('intro', 'Giriş metni'),
            static::button(),
            static::common(),
        ]);
    }

    public static function text(): Block
    {
        return Block::make('text')->label('Metin')->icon('heroicon-o-document-text')->schema([
            static::heading(),
            Localized::tabs(fn (string $l) => [
                RichEditor::make("body.{$l}")->label('Metin')->toolbarButtons([
                    ['bold', 'italic', 'link'], ['h2', 'h3', 'blockquote'], ['bulletList', 'orderedList'], ['undo', 'redo'],
                ]),
            ], 'body'),
            Select::make('width')->label('Genişlik')->options(['narrow' => 'Dar (okuma)', 'wide' => 'Geniş'])->default('narrow'),
            Toggle::make('dropcap')->label('İlk harf büyük (süslü başlangıç)'),
            static::common(),
        ]);
    }

    public static function image(): Block
    {
        return Block::make('image')->label('Görsel')->icon('heroicon-o-photo')->schema([
            FileUpload::make('image')->label('Görsel')->image()->imageEditor()->disk('public')->directory('pages')->required(),
            Localized::tabs(fn (string $l) => [
                TextInput::make("alt.{$l}")->label('Alternatif metin (erişilebilirlik)'),
                TextInput::make("caption.{$l}")->label('Alt yazı'),
            ], 'image'),
            Select::make('width')->label('Genişlik')->options(['narrow' => 'Dar', 'wide' => 'Geniş', 'full' => 'Tam ekran'])->default('wide'),
            static::common(false),
        ]);
    }

    public static function cta(): Block
    {
        return Block::make('cta')->label('Çağrı (bağlantılı kutu)')->icon('heroicon-o-cursor-arrow-rays')->schema([
            static::heading(),
            Localized::textarea('text', 'Metin'),
            static::button(),
            TextInput::make('url')->label('Bağlantı adresi')->placeholder('/iletisim veya https://...'),
            static::common(false),
        ]);
    }
}
