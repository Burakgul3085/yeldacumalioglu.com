<?php

namespace App\Filament\Support;

use App\Models\Tag;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * Kitap türü / arşiv etiketi kutusu. Etiketlerin ayrı bir listesi yok:
 * yeni etiket kutunun + düğmesiyle eklenir, seçili etiketlerin adı "Adları düzelt" ile düzeltilir.
 */
class TagField
{
    public static function make(string $type, string $label, string $itemLabel): Select
    {
        return Select::make('tags')->label($label)
            ->relationship('tags', 'slug', fn ($query) => $query->where('type', $type))
            ->getOptionLabelFromRecordUsing(fn (Tag $t) => $t->t('name'))
            ->multiple()->preload()->searchable()
            ->createOptionForm([
                TextInput::make('name.tr')->label($itemLabel)->required()->maxLength(80),
                TextInput::make('name.en')->label('İngilizcesi')->maxLength(80),
            ])
            ->createOptionUsing(fn (array $data) => Tag::create(['type' => $type, 'name' => $data['name']])->id)
            ->hintAction(static::renameAction($type));
    }

    protected static function renameAction(string $type): Action
    {
        return Action::make('renameTags')
            ->label('Adları düzelt')
            ->icon('heroicon-m-pencil-square')
            ->visible(fn ($state) => filled($state))
            ->modalHeading('Seçili adları düzelt')
            ->modalDescription('Yeni ad, bu etiketin geçtiği her yerde görünür.')
            ->modalSubmitActionLabel('Kaydet')
            ->fillForm(fn ($state) => [
                'items' => Tag::query()->where('type', $type)->whereKey((array) $state)->orderBy('id')->get()
                    ->map(fn (Tag $t) => ['id' => $t->id, 'tr' => $t->name['tr'] ?? null, 'en' => $t->name['en'] ?? null])
                    ->all(),
            ])
            ->schema([
                Repeater::make('items')->hiddenLabel()
                    ->schema([
                        Hidden::make('id'),
                        TextInput::make('tr')->label('Türkçe')->required()->maxLength(80),
                        TextInput::make('en')->label('İngilizcesi')->maxLength(80),
                    ])
                    ->columns(2)->addable(false)->deletable(false)->reorderable(false),
            ])
            ->action(function (array $data) use ($type) {
                foreach ($data['items'] ?? [] as $item) {
                    $tag = Tag::query()->where('type', $type)->find($item['id'] ?? null);
                    $tag?->update(['name' => ['tr' => $item['tr'], 'en' => filled($item['en'] ?? null) ? $item['en'] : null]]);
                }
                Notification::make()->success()->title('Adlar düzeltildi')->send();
            });
    }
}
