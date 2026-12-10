<?php

namespace App\Filament\Pages;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Resources\Imprints\ImprintResource;
use App\Filament\Support\Localized;
use App\Filament\Support\Nav;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/** Her sayfanın en altındaki alt bilgi ve sosyal medya hesapları. */
class FooterSocial extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3-bottom-left';

    protected static string|\UnitEnum|null $navigationGroup = Nav::SITE;

    protected static ?string $navigationLabel = 'Alt bilgi ve sosyal medya';

    protected static ?string $title = 'Alt bilgi ve sosyal medya';

    protected static ?string $slug = 'alt-bilgi';

    protected static ?int $navigationSort = 2;

    protected ?string $subheading = 'Her sayfanın en altındaki kapanış cümlesi, mühür yazısı ve sosyal medya hesapları. Hesaplar e-postaların altında da görünür.';

    protected static function settingKeys(): array
    {
        return ['footer.motto' => null, 'footer.seal' => null, 'social.accounts' => []];
    }

    protected function fields(): array
    {
        return [
            Section::make('Alt bilgi')->schema([
                Localized::tabs(fn (string $l) => [
                    EmphasisInput::make("footer.motto.{$l}")->label('Kapanış cümlesi')
                        ->placeholder('Kitaplarla geçen bir ömrün *açık* defteri.'),
                    TextInput::make("footer.seal.{$l}")->label('Mühür yazısı (dairesel)')->placeholder('YELDA CUMALIOĞLU KİTAPLIĞINDAN · İSTANBUL')
                        ->helperText('Alt bilgideki dönen mühürde daire boyunca yazılır; sonuna ayraç koymanıza gerek yok.'),
                ], 'footer'),
            ]),
            Section::make('Sosyal medya hesapları')->description('Sırayı sürükleyerek değiştirebilirsiniz.')->schema([
                Repeater::make('social.accounts')->hiddenLabel()->schema([
                    Select::make('platform')->label('Platform')->options(ImprintResource::platforms())->required(),
                    TextInput::make('label')->label('Görünen ad')->placeholder('Instagram'),
                    TextInput::make('handle')->label('Kullanıcı adı')->placeholder('@yeldac7')->helperText('Boş bırakılırsa adresten üretilir.'),
                    TextInput::make('url')->label('Adres')->webAddress()->required(),
                ])->columns(4)->reorderable()->defaultItems(0)->addActionLabel('Hesap ekle'),
            ]),
        ];
    }
}
