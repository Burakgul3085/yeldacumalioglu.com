<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\TagsInput;

/**
 * Birkaç kısa ifade (unvanlar, yayınevinin alanları): kişi yazıp Enter'a basar, her biri ayrı etiket olur;
 * sırası sürüklenerek değişir. Veri eskisi gibi tek satır metin olarak saklanır ("Yayıncı, Yazar" /
 * "Edebiyat · Araştırma"), bu yüzden sitede hiçbir şey değişmez. Eski kayıtlardaki "," "·" "•" "|" ayraçları okunur.
 */
class TextListInput
{
    public static function make(string $name, string $join): TagsInput
    {
        $splitter = '/\s*[·•|,]\s*/u';

        return TagsInput::make($name)
            ->separator($join)
            ->afterStateHydrated(function (TagsInput $component, $state): void {
                if (! is_array($state)) {
                    $component->state(array_values(array_filter(
                        preg_split('/\s*[·•|,]\s*/u', (string) $state, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                        fn ($t) => filled(trim($t)),
                    )));
                }
            })
            // etiketin içine ayraç girerse sitede ikiye bölünürdü: ayraç tuşları yeni etiket açar, kalanlar temizlenir
            ->splitKeys(['Tab', ',', '·', '|'])
            ->dehydrateStateUsing(fn ($state) => collect((array) $state)
                ->map(fn ($t) => trim((string) preg_replace($splitter, ' ', (string) $t)))
                ->filter()->implode($join) ?: null)
            ->reorderable()
            ->placeholder('Yazın ve Enter’a basın');
    }
}
