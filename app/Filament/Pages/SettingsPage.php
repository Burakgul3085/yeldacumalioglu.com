<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Artisan;

/**
 * Ayar ekranlarının ortak temeli. Her ekran yalnızca kendi anahtarlarını okur ve yazar
 * (settingKeys); aynı ayar grubunu paylaşan başka bir ekranın değerlerine dokunmaz.
 * Örn. "media" grubunda ana portre Site kimliği'nden, portre sayfası fotoğrafı Portre sayfası'ndan değişir.
 */
abstract class SettingsPage extends Page
{
    public ?array $data = [];

    /** Bu ekranın yönettiği ayarlar: 'grup.anahtar' => hiç kaydedilmemişse varsayılan */
    abstract protected static function settingKeys(): array;

    /** @return array<Component|Field> */
    abstract protected function fields(): array;

    public function mount(): void
    {
        $this->form->fill($this->loadState());
    }

    protected function loadState(): array
    {
        $state = [];
        foreach (static::settingKeys() as $path => $default) {
            data_set($state, $path, Setting::get($path) ?? $default);
        }

        return $state;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Kaydet')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $this->storeSettings($state);
        $this->afterSave($state);
        Artisan::call('view:clear');

        Notification::make()->title('Kaydedildi')->body('Değişiklikler sitede görünüyor.')->success()->send();
    }

    /** Ayarların dışında kalan verileri (menü, ana sayfa bloğu…) kaydetmek için */
    protected function afterSave(array $state): void {}

    /** Yalnızca bu ekranın anahtarlarını, grubun geri kalanını koruyarak yazar. */
    protected function storeSettings(array $state): void
    {
        $groups = [];
        foreach (array_keys(static::settingKeys()) as $path) {
            [$group, $rest] = explode('.', $path, 2);
            $groups[$group] ??= (array) Setting::get($group, []);
            data_set($groups[$group], $rest, data_get($state, $path));
        }
        foreach ($groups as $group => $value) {
            Setting::put($group, $value);
        }
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['super-admin', 'editor']);
    }
}
