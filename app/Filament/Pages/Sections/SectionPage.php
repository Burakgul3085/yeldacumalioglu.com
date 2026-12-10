<?php

namespace App\Filament\Pages\Sections;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Localized;
use App\Filament\Support\PageBlocks;
use App\Models\MenuItem;
use App\Models\Page as SitePage;
use App\Models\Setting;
use App\Support\Locale;
use App\Support\PageTexts;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Bir site bölümünün "… sayfası" ekranı: o bölümle ilgili her şey tek yerde.
 *
 *  - Sayfa: büyük başlık ve giriş cümlesi (+ bölüme özgü ayarlar)
 *  - Menüde: sitenin menüsündeki adı, görünüp görünmediği
 *  - Ana sayfada: ana sayfadaki bölümünün başlığı, düğmesi, kaç kayıt gösterileceği, gizle / göster
 *
 * Veri kopyalanmaz: metinler ayarlarda, menü adı menü kaydında, ana sayfa bölümü ana sayfanın
 * bloğunda kalır; bu ekran onları birlikte gösterip kaydeder. Ana sayfa düzenleyicisi de aynı bloğu açar.
 */
abstract class SectionPage extends SettingsPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 0;

    /** Sitedeki rota adı (menü kaydı ve "Sitede gör" bağlantısı için), ör. writings.index */
    abstract public static function route(): string;

    /** PageTexts'teki bölüm anahtarı; başlığı / girişi panelden değişmeyen bölümlerde null */
    public static function textsKey(): ?string
    {
        return null;
    }

    /** Bu bölüme ait ana sayfa blokları: tür => ekrandaki başlık */
    public static function homeBlocks(): array
    {
        return [];
    }

    /** Bölüme özgü ek ayarların alanları ("Sayfa" sekmesinde, metinlerin altında) */
    protected function pageFields(): array
    {
        return [];
    }

    protected static function settingKeys(): array
    {
        return [];
    }

    /** Hangi ana sayfa bloğunun hangi ekranda düzenlendiği (ana sayfa düzenleyicisindeki not için) */
    public static function forHomeBlock(string $type): ?string
    {
        foreach ([AboutSection::class, ImprintsSection::class, WritingsSection::class, ArchiveSection::class, PressSection::class, EventsSection::class] as $page) {
            if (array_key_exists($type, $page::homeBlocks())) {
                return $page;
            }
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('site')->label('Sitede gör')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(fn () => rescue(fn () => lroute(static::route()), null, false), shouldOpenInNewTab: true),
        ];
    }

    // ------------------------------------------------------------------ yükleme

    protected function loadState(): array
    {
        $state = parent::loadState();

        // başlık ve giriş: yazılmamışsa bugünkü metin hazır gelir (değiştirilmezse yine varsayılan kullanılır)
        if ($key = static::textsKey()) {
            foreach (array_keys(PageTexts::SECTIONS[$key]) as $field) {
                foreach (array_keys(Locale::SUPPORTED) as $l) {
                    // yer tutucular (:count) bugünkü değeriyle gösterilir: kişi hiçbir işaret görmez
                    $state['_texts'][$field][$l] = PageTexts::fill(
                        (string) (setting("pages.{$key}.{$field}.{$l}") ?: PageTexts::default($key, $field, $l)),
                        PageTexts::replacements($key),
                    );
                }
            }
        }

        foreach ($this->menuItems() as $item) {
            $state['_menu'][$item->id] = ['label' => (array) $item->getAttribute('label'), 'is_active' => (bool) $item->is_active];
        }

        $blocks = SitePage::homePage()?->blocks ?? [];
        foreach (array_keys(static::homeBlocks()) as $type) {
            $block = collect($blocks)->first(fn ($b) => ($b['type'] ?? null) === $type);
            if ($block) {
                $state['_home'][$type] = $block['data'] ?? [];
            }
        }

        return $state;
    }

    /** @return Collection<int, MenuItem> */
    protected function menuItems()
    {
        return MenuItem::query()->where('link_type', 'route')->where('route_name', static::route())
            ->orderByRaw("location = 'header' desc")->orderBy('sort')->get();
    }

    // ------------------------------------------------------------------ form

    protected function fields(): array
    {
        $tabs = [Tab::make('Sayfa')->icon('heroicon-o-document-text')->schema($this->pageTab())];
        $tabs[] = Tab::make('Menüde')->icon('heroicon-o-bars-3')->schema($this->menuTab());
        if (static::homeBlocks()) {
            $tabs[] = Tab::make('Ana sayfada')->icon('heroicon-o-home')->schema($this->homeTab());
        }

        return [Tabs::make('section')->tabs($tabs)->persistTabInQueryString()->columnSpanFull()];
    }

    protected function pageTab(): array
    {
        $fields = [];
        if ($key = static::textsKey()) {
            $fields[] = Section::make('Sayfanın başlığı ve giriş cümlesi')
                ->description('Sayfanın en üstünde büyük harflerle görünür. Bir dili boş bırakırsanız o dilin hazır metni kullanılır.')
                ->schema([
                    Localized::tabs(fn (string $l) => [
                        EmphasisInput::make("_texts.title.{$l}")->label('Başlık')->maxLength(80),
                        Textarea::make("_texts.lede.{$l}")->label('Giriş cümlesi')->rows(3)->maxLength(400)
                            ->helperText($key === 'imprints' ? 'Cümleyi değiştirmezseniz içindeki yayınevi sayısı, yayınevi eklendikçe kendiliğinden güncellenir. Değiştirirseniz sayıyı siz yazarsınız.' : null),
                    ], 'texts'),
                ]);
        }

        return [...$fields, ...$this->pageFields()];
    }

    protected function menuTab(): array
    {
        $items = $this->menuItems();
        if ($items->isEmpty()) {
            return [Html::make(new HtmlString('<p style="font-size:14px;color:#6b6257">Bu sayfa şu an sitenin menüsünde yok. Menüye eklemek için <b>Site geneli › Menü sırası</b> ekranından yeni bağlantı ekleyin.</p>'))];
        }

        return [
            Html::make(new HtmlString('<p style="margin:0;font-size:14px;color:#6b6257">Sitenin menüsünde bu sayfaya giden bağlantı. Menüdeki sırayı <b>Site geneli › Menü sırası</b> ekranından değiştirebilirsiniz.</p>')),
            ...$items->map(fn (MenuItem $item) => Section::make(MenuItem::LOCATIONS[$item->location] ?? $item->location)->compact()->schema([
                Localized::tabs(fn (string $l, bool $default) => [
                    TextInput::make("_menu.{$item->id}.label.{$l}")->label('Menüdeki adı')->required($default)->maxLength(60),
                ], "menu-{$item->id}"),
                Toggle::make("_menu.{$item->id}.is_active")->label('Menüde göster'),
            ]))->all(),
        ];
    }

    protected function homeTab(): array
    {
        $home = SitePage::homePage();
        $out = [Html::make(new HtmlString('<p style="margin:0;font-size:14px;color:#6b6257">Ana sayfadaki bu bölümün ayarları. Bölümlerin ana sayfadaki sırası <a href="'.e($home ? PageResource::getUrl('edit', ['record' => $home]) : PageResource::getUrl()).'" wire:navigate style="color:#6E1A1F;font-weight:600;text-decoration:underline">Ana sayfa</a> ekranından değişir.</p>'))];

        foreach (static::homeBlocks() as $type => $label) {
            $method = "{$type}Fields";
            $exists = collect($home?->blocks ?? [])->contains(fn ($b) => ($b['type'] ?? null) === $type);
            $out[] = $exists
                ? Section::make($label)->schema([Group::make(PageBlocks::$method())->statePath("_home.{$type}")])
                : Section::make($label)->schema([Html::make(new HtmlString('<p style="font-size:14px;color:#6b6257">Bu bölüm ana sayfada yok. Eklemek için Ana sayfa ekranında <b>Blok ekle</b> düğmesini kullanın.</p>'))]);
        }

        return $out;
    }

    // ------------------------------------------------------------------ kaydetme

    protected function afterSave(array $state): void
    {
        if ($key = static::textsKey()) {
            $pages = (array) setting('pages', []);
            foreach (array_keys(PageTexts::SECTIONS[$key]) as $field) {
                foreach (array_keys(Locale::SUPPORTED) as $l) {
                    $value = trim((string) data_get($state, "_texts.{$field}.{$l}"));
                    // hazır metinle aynıysa saklanmaz: hazır metin (ve içindeki yayınevi sayısı) sitede kendiliğinden güncel kalır
                    $isDefault = in_array($value, [PageTexts::default($key, $field, $l), PageTexts::filledDefault($key, $field, $l)], true);
                    data_set($pages, "{$key}.{$field}.{$l}", $value === '' || $isDefault ? null : $value);
                }
            }
            Setting::put('pages', $pages);
        }

        foreach ($this->menuItems() as $item) {
            if ($in = data_get($state, "_menu.{$item->id}")) {
                $item->update(['label' => array_filter((array) $in['label'], 'filled'), 'is_active' => (bool) ($in['is_active'] ?? false)]);
            }
        }

        $home = SitePage::homePage();
        if ($home && filled($state['_home'] ?? null)) {
            $blocks = $home->blocks ?? [];
            foreach ($state['_home'] as $type => $data) {
                foreach ($blocks as $k => $b) {
                    if (($b['type'] ?? null) === $type) {
                        // ekranda olmayan alanlar (ör. bloğa sonradan eklenmiş ayarlar) korunur
                        $blocks[$k]['data'] = array_replace((array) ($b['data'] ?? []), (array) $data);
                        break;
                    }
                }
            }
            $home->update(['blocks' => $blocks]);
        }
    }
}
