<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Portre sayfası: giriş metni, fotoğraf, kısa biyografi, künye, basın dosyaları; ana sayfadaki zaman tüneli ve sözler. */
class AboutSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::PORTRE;

    protected static ?string $navigationLabel = 'Portre sayfası';

    protected static ?string $title = 'Portre sayfası';

    protected static ?string $slug = 'portre-sayfasi';

    protected ?string $subheading = 'Portre sayfasındaki giriş metni, fotoğraf, kısa biyografi ve basın dosyaları; menüdeki adı ve ana sayfadaki zaman tüneli ile sözler bölümü. Dönemler ve sözlerin kendisi soldaki listelerden düzenlenir.';

    public static function route(): string
    {
        return 'about';
    }

    public static function homeBlocks(): array
    {
        return ['timeline' => 'Ana sayfadaki zaman tüneli bölümü', 'quotes' => 'Ana sayfadaki dönen sözler bölümü'];
    }

    protected static function settingKeys(): array
    {
        return ['about.intro' => null, 'about.portrait_caption' => null, 'about.closing' => null, 'about.bio' => null, 'about.facts' => [],
            'media.portrait_alt' => null, 'media.presskit' => []];
    }

    protected function pageFields(): array
    {
        return [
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
        ];
    }
}
