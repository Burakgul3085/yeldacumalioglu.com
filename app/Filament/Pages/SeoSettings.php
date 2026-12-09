<?php

namespace App\Filament\Pages;

use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;

/** Arama motorları ve ziyaretçi istatistiği. */
class SeoSettings extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $navigationLabel = 'SEO ve analiz';

    protected static ?string $title = 'SEO ve analiz';

    protected static ?string $slug = 'seo';

    protected static ?int $navigationSort = 6;

    protected ?string $subheading = 'Google’da görünen varsayılan başlık ve açıklama, Google Analytics ve Search Console.';

    protected static function settingKeys(): array
    {
        return ['seo.title' => null, 'seo.description' => null, 'seo.ga_id' => null, 'seo.google_verification' => null, 'seo.indexable' => true];
    }

    protected function fields(): array
    {
        return [
            Localized::tabs(fn (string $l) => [
                TextInput::make("seo.title.{$l}")->label('Varsayılan başlık')->maxLength(70),
                Textarea::make("seo.description.{$l}")->label('Varsayılan açıklama')->rows(2)->maxLength(170),
            ], 'seo'),
            Grid::make(2)->schema([
                TextInput::make('seo.ga_id')->label('Google Analytics ölçüm kimliği')->placeholder('G-XXXXXXX')
                    ->helperText('Yalnızca ziyaretçi çerez onayı verirse yüklenir.'),
                TextInput::make('seo.google_verification')->label('Google Search Console doğrulama kodu'),
                Toggle::make('seo.indexable')->label('Arama motorları siteyi dizine eklesin'),
            ]),
        ];
    }
}
