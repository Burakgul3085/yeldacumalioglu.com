<?php

namespace App\Filament\Pages;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/** Sitenin her yerinde görünenler: ad, monogram, kısa tanım, ana portre, imza, site ikonu. */
class SiteIdentity extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $navigationLabel = 'Site kimliği';

    protected static ?string $title = 'Site kimliği';

    protected static ?string $slug = 'site-kimligi';

    protected static ?int $navigationSort = 1;

    protected ?string $subheading = 'Sitenin her sayfasında görünenler: ad, monogram, kısa tanım, ana portre, imza ve site ikonu.';

    protected static function settingKeys(): array
    {
        return [
            'general.site_name' => 'Yelda Cumalıoğlu',
            'general.monogram' => 'YC',
            'general.tagline' => null,
            'general.en_enabled' => true,
            'media.portrait' => null,
            'media.signature' => null,
            'media.favicon' => null,
            'media.og_image' => null,
        ];
    }

    protected function fields(): array
    {
        return [
            Section::make('Ad ve tanım')->schema([
                Grid::make(2)->schema([
                    TextInput::make('general.site_name')->label('Site adı')->required(),
                    TextInput::make('general.monogram')->label('Monogram')->maxLength(3)->helperText('Logodaki daire içindeki harfler, ör. YC.'),
                ]),
                Localized::tabs(fn (string $l) => [
                    TextInput::make("general.tagline.{$l}")->label('Kısa tanım')->placeholder('Yayıncı · Yazar'),
                ], 'general'),
                Toggle::make('general.en_enabled')->label('İngilizce sürüm açık'),
            ]),
            Section::make('Görseller')->schema([
                Grid::make(2)->schema([
                    FileUpload::make('media.portrait')->label('Ana portre')->image()->imageEditor()->disk('public')->directory('site')
                        ->helperText('Ana sayfanın girişinde ve panel giriş ekranında kullanılır.'),
                    FileUpload::make('media.signature')->label('İmza (şeffaf PNG / SVG)')->disk('public')->directory('site')
                        ->acceptedFileTypes(['image/png', 'image/svg+xml', 'image/webp'])->hint('PNG, SVG, WEBP · en fazla '.Uploads::mb(Uploads::IMAGE_KB))
                        ->helperText('Kalemimden bölümünde ve e-postaların altında görünür.'),
                    FileUpload::make('media.favicon')->label('Site ikonu (512×512)')->image()->disk('public')->directory('site')
                        ->helperText('Tarayıcı sekmesinde görünen küçük simge.'),
                    FileUpload::make('media.og_image')->label('Paylaşım görseli (1200×630)')->image()->disk('public')->directory('site')
                        ->helperText('Site bağlantısı WhatsApp, X, Facebook gibi yerlerde paylaşılınca görünen görsel.'),
                ]),
            ]),
        ];
    }
}
