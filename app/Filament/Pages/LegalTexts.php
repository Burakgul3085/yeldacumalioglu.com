<?php

namespace App\Filament\Pages;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;

/** KVKK, çerez politikası ve çerez bildirimi. (Formun onay cümlesi İletişim sayfası'nda.) */
class LegalTexts extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $navigationLabel = 'Yasal metinler';

    protected static ?string $title = 'Yasal metinler';

    protected static ?string $slug = 'yasal-metinler';

    protected static ?int $navigationSort = 5;

    protected ?string $subheading = 'KVKK aydınlatma metni, çerez politikası ve sitenin altında çıkan çerez bildirimi. Boş bırakılan metnin yerine hazır metin gösterilir.';

    protected static function settingKeys(): array
    {
        return ['legal.privacy' => null, 'legal.cookies' => null, 'legal.cookie_banner' => null];
    }

    protected function fields(): array
    {
        return [
            Localized::tabs(fn (string $l) => [
                RichEditor::make("legal.privacy.{$l}")->label('KVKK aydınlatma metni'),
                RichEditor::make("legal.cookies.{$l}")->label('Çerez politikası'),
                Textarea::make("legal.cookie_banner.{$l}")->label('Çerez bildirimi kısa metni')->rows(2),
            ], 'legal'),
        ];
    }
}
