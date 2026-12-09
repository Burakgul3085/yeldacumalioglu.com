<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/** Yayınevleri sayfası: başlık ve giriş, menüdeki adı, ana sayfadaki bölümü. */
class ImprintsSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::IMPRINTS;

    protected static ?string $navigationLabel = 'Yayınevleri sayfası';

    protected static ?string $title = 'Yayınevleri sayfası';

    protected static ?string $slug = 'yayinevleri-sayfasi';

    protected ?string $subheading = 'Yayınevleri sayfasının başlığı ve girişi, alt bilgideki yayınevleri şeridi, menüdeki adı ve ana sayfadaki kitap rafı. Yayınevleri ve kitaplar soldaki listelerden düzenlenir; yazar ve çevirmenler kitabın kendi formundan eklenir.';

    public static function route(): string
    {
        return 'imprints.index';
    }

    public static function textsKey(): ?string
    {
        return 'imprints';
    }

    public static function homeBlocks(): array
    {
        return ['shelf' => 'Ana sayfadaki kitap rafı'];
    }

    protected static function settingKeys(): array
    {
        return ['footer.show_imprints' => true, 'footer.imprints_label' => null];
    }

    protected function pageFields(): array
    {
        return [
            Section::make('Alt bilgideki yayınevleri şeridi')->description('Her sayfanın en altında yayınevlerinin logolarıyla görünen şerit.')->schema([
                Toggle::make('footer.show_imprints')->label('Yayınevleri şeridini göster'),
                Localized::tabs(fn (string $l) => [
                    TextInput::make("footer.imprints_label.{$l}")->label('Şeridin başlığı')->placeholder('Destek Medya Grubu yayınevleri'),
                ], 'footer-imprints'),
            ]),
        ];
    }
}
