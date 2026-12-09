<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Nav;

/** Arşiv sayfası: başlık ve giriş, menüdeki adı, ana sayfadaki bölümü. */
class ArchiveSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::ARCHIVE;

    protected static ?string $navigationLabel = 'Arşiv sayfası';

    protected static ?string $title = 'Arşiv sayfası';

    protected static ?string $slug = 'arsiv-sayfasi';

    protected ?string $subheading = 'Arşiv sayfasının başlığı ve girişi, menüdeki adı ve ana sayfadaki Arşivden bölümü. Albümler ve fotoğraflar soldaki listeden düzenlenir.';

    public static function route(): string
    {
        return 'archive.index';
    }

    public static function textsKey(): ?string
    {
        return 'archive';
    }

    public static function homeBlocks(): array
    {
        return ['archive' => 'Ana sayfadaki Arşivden bölümü'];
    }
}
