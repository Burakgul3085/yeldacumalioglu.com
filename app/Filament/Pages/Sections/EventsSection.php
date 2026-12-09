<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Support\Nav;

/** Etkinlikler sayfası: başlık ve giriş, menüdeki adı, ana sayfadaki bölümü. */
class EventsSection extends SectionPage
{
    protected static string|\UnitEnum|null $navigationGroup = Nav::EVENTS;

    protected static ?string $navigationLabel = 'Etkinlikler sayfası';

    protected static ?string $title = 'Etkinlikler sayfası';

    protected static ?string $slug = 'etkinlikler-sayfasi';

    protected ?string $subheading = 'Etkinlikler sayfasının başlığı ve girişi, menüdeki adı ve ana sayfadaki Etkinlikler bölümü. Etkinlikler soldaki listeden düzenlenir.';

    public static function route(): string
    {
        return 'events.index';
    }

    public static function textsKey(): ?string
    {
        return 'events';
    }

    public static function homeBlocks(): array
    {
        return ['events' => 'Ana sayfadaki Etkinlikler bölümü'];
    }
}
