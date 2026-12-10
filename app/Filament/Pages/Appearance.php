<?php

namespace App\Filament\Pages;

use App\Filament\Support\Nav;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;

/** Renkler, tema, kâğıt dokusu, animasyonlar. */
class Appearance extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SYSTEM;

    protected static ?string $navigationLabel = 'Görünüm';

    protected static ?string $title = 'Görünüm';

    protected static ?string $slug = 'gorunum';

    protected static ?int $navigationSort = 5;

    protected ?string $subheading = 'Sitenin renkleri, gece / gündüz teması, kâğıt dokusu ve animasyonlar.';

    /** Renkler sitenin kâğıt / varak havasını tek tıkla bozabilir: yalnızca süper yönetici. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    protected static function settingKeys(): array
    {
        return [
            'appearance.default_theme' => 'auto',
            'appearance.accent' => '#6E1A1F',
            'appearance.gold' => '#A8864A',
            'appearance.paper_texture' => true,
            'appearance.animations' => true,
        ];
    }

    protected function fields(): array
    {
        return [
            Grid::make(3)->schema([
                Select::make('appearance.default_theme')->label('Varsayılan tema')
                    ->options(['auto' => 'Ziyaretçinin cihazına göre', 'light' => 'Gündüz (kâğıt)', 'dark' => 'Gece (kütüphane)']),
                ColorPicker::make('appearance.accent')->label('Vurgu rengi (gündüz)'),
                ColorPicker::make('appearance.gold')->label('Varak rengi'),
                Toggle::make('appearance.paper_texture')->label('Kâğıt dokusu'),
                Toggle::make('appearance.animations')->label('Animasyonlar'),
            ]),
        ];
    }
}
