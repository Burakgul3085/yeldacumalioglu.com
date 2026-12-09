<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Nav;

/** Basında sayfası: başlık ve giriş, menüdeki adı, ana sayfadaki bölümü. */
class PressSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::PRESS;

    protected static ?string $navigationLabel = 'Basında sayfası';

    protected static ?string $title = 'Basında sayfası';

    protected static ?string $slug = 'basinda-sayfasi';

    protected ?string $subheading = 'Basında sayfasının başlığı ve girişi, menüdeki adı ve ana sayfadaki Basında bölümü. Haber ve röportajlar soldaki listeden düzenlenir.';

    public static function route(): string
    {
        return 'press.index';
    }

    public static function textsKey(): ?string
    {
        return 'press';
    }

    public static function homeBlocks(): array
    {
        return ['press' => 'Ana sayfadaki Basında bölümü'];
    }
}
