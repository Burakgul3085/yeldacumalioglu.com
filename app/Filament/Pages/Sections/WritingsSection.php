<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Nav;

/** Kalemimden sayfası: başlık ve giriş, menüdeki adı, ana sayfadaki bölümü. */
class WritingsSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::WRITINGS;

    protected static ?string $navigationLabel = 'Kalemimden sayfası';

    protected static ?string $title = 'Kalemimden sayfası';

    protected static ?string $slug = 'kalemimden-sayfasi';

    protected ?string $subheading = 'Kalemimden sayfasının başlığı ve girişi, menüdeki adı ve ana sayfadaki Kalemimden bölümü (yazılar, kendi kitapları, imza). Yazılar ve kitaplar soldaki listelerden düzenlenir.';

    public static function route(): string
    {
        return 'writings.index';
    }

    public static function textsKey(): ?string
    {
        return 'writings';
    }

    public static function homeBlocks(): array
    {
        return ['writings' => 'Ana sayfadaki Kalemimden bölümü'];
    }
}
