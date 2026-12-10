<?php

namespace App\Filament\Support;

use App\Support\Locale;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Columns\TextColumn;

/**
 * Çok dilli form alanları: her dil için bir sekme.
 * Localized::tabs(fn (string $l) => [TextInput::make("title.$l")])
 */
class Localized
{
    public static function tabs(Closure $fields, ?string $key = null): Tabs
    {
        $tabs = [];
        foreach (Locale::SUPPORTED as $code => $name) {
            $tabs[] = Tab::make($name)
                ->key(($key ?? 'lang').'-'.$code)
                ->badge(strtoupper($code))
                ->schema($fields($code, $code === Locale::DEFAULT));
        }

        return Tabs::make($key ?? 'Diller')->key($key ?? 'lang-tabs')->tabs($tabs)->columnSpanFull();
    }

    /** Tek alanlık kısa yol: Localized::text('title', 'Başlık', required: true) */
    public static function text(string $name, string $label, bool $required = false, ?string $helper = null): Tabs
    {
        return static::tabs(fn (string $l, bool $default) => [
            TextInput::make("{$name}.{$l}")->label($label)->required($required && $default)->maxLength(500)->helperText($helper),
        ], $name);
    }

    public static function textarea(string $name, string $label, bool $required = false, int $rows = 3, ?string $helper = null): Tabs
    {
        return static::tabs(fn (string $l, bool $default) => [
            Textarea::make("{$name}.{$l}")->label($label)->rows($rows)->required($required && $default)->helperText($helper),
        ], $name);
    }

    /** Tablo sütunu: aktif dilde gösterir, iki dilde aranabilir */
    public static function column(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label($label)
            ->formatStateUsing(fn ($state, $record) => tr($record->getAttribute($name)))
            ->getStateUsing(fn ($record) => tr($record->getAttribute($name)))
            ->searchable(query: fn ($query, string $search) => $query->whereLocalizedLike($name, $search))
            ->wrap();
    }

    /** Tüm içeriklerde ortak SEO bölümü */
    public static function seoSection(): Section
    {
        return Section::make('Google’da nasıl görünsün? (isteğe bağlı)')
            ->description('Google aramalarında ve paylaşılan bağlantılarda görünen başlık ve kısa açıklama. Boş bırakılırsa sayfanın kendi başlığı ve özetinden otomatik üretilir.')
            ->collapsed()
            ->schema([
                static::tabs(fn (string $l) => [
                    TextInput::make("seo.title.{$l}")->label('Google’da görünen başlık')->maxLength(70),
                    Textarea::make("seo.description.{$l}")->label('Google’da görünen kısa açıklama')->rows(2)->maxLength(170),
                ], 'seo'),
                FileUpload::make('seo.image')->label('Bağlantı paylaşılınca görünen görsel (yatay, en iyi 1200×630)')->image()->disk('public')->directory('seo'),
            ]);
    }
}
