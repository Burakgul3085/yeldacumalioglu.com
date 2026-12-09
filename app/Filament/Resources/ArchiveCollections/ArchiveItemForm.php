<?php

namespace App\Filament\Resources\ArchiveCollections;

use App\Filament\Support\Localized;
use App\Models\ArchiveItem;
use App\Models\Tag;
use App\Support\Uploads;
use Closure;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/**
 * Albümdeki bir kaydın sade formu: dosya, başlık, kısa not, tarih, yer, sitede göster.
 * Geri kalan her şey kapalı "Ayrıntılar" bölümünde.
 */
class ArchiveItemForm
{
    public static function schema(): array
    {
        return [
            SpatieMediaLibraryFileUpload::make('files')->label('Dosya')->collection('files')
                ->multiple()->reorderable()->openable()->downloadable()->previewable()
                ->visibility('private')
                // tür bazlı sınır: fotoğraf 30, PDF/ses 100, video 150 MB
                ->acceptedFileTypes(Uploads::ARCHIVE_TYPES)->maxSize(Uploads::MAX_KB)->rule(Uploads::perTypeRule())
                ->hint(Uploads::archiveHint())
                ->helperText('Fotoğraf, PDF, ses ya da video. Bir kayda birden fazla dosya eklenebilir (ör. mektubun iki yüzü); ilk dosya galeride görünür.'),

            Localized::tabs(fn (string $l, bool $d) => [
                TextInput::make("title.{$l}")->label('Başlık')->maxLength(200)
                    ->placeholder($d ? 'Ör. Frankfurt Kitap Fuarı, standın açılışı' : 'Opening of the stand, Frankfurt Book Fair')
                    ->helperText($d ? 'Boş bırakılabilir; fotoğrafın altında yalnızca yazılanlar görünür.' : null),
                RichEditor::make("description.{$l}")->label('Kısa not')
                    ->toolbarButtons([['bold', 'italic', 'link'], ['undo', 'redo']]),
            ], 'item'),

            Grid::make(2)->schema([
                TextInput::make('date_text')->label('Tarih')->placeholder(ArchiveItem::DATE_HINT)
                    ->formatStateUsing(fn (?ArchiveItem $record) => $record?->date_text)
                    ->rule(fn () => function (string $attribute, $value, Closure $fail) {
                        if (ArchiveItem::parseDate((string) $value) === false) {
                            $fail('Tarih anlaşılamadı. '.ArchiveItem::DATE_HINT);
                        }
                    }),
                TextInput::make('location')->label('Yer')->placeholder('İstanbul'),
            ]),

            Toggle::make('visibility')->label('Sitede göster')
                ->helperText('Kapalıysa yalnızca panelde görünür.')
                ->formatStateUsing(fn ($state) => $state !== 'private')
                ->dehydrateStateUsing(fn ($state) => $state ? 'public' : 'private'),

            Section::make('Ayrıntılar (isteğe bağlı)')->collapsed()->compact()->schema([
                Grid::make(2)->schema([
                    TextInput::make('embed_url')->label('Video bağlantısı (YouTube / Vimeo)')->url()->columnSpanFull(),
                    Select::make('people')->label('Fotoğraftaki kişiler')->relationship('people', 'name')->multiple()->preload()->searchable()
                        ->createOptionForm([TextInput::make('name')->label('Ad soyad')->required()->maxLength(120)]),
                    Select::make('tags')->label('Etiketler')->relationship('tags', 'slug', fn ($query) => $query->where('type', 'archive'))
                        ->getOptionLabelFromRecordUsing(fn (Tag $t) => $t->t('name'))->multiple()->preload()
                        ->createOptionForm([TextInput::make('name.tr')->label('Etiket')->required(), TextInput::make('name.en')->label('İngilizcesi')])
                        ->createOptionUsing(fn (array $data) => Tag::create(['type' => 'archive', 'name' => $data['name']])->id),
                    TextInput::make('credit')->label('Fotoğraf / telif notu')->placeholder('Fotoğraf: …'),
                    TextInput::make('source')->label('Kaynak')->placeholder('Kişisel arşiv'),
                    Toggle::make('is_featured')->label('Ana sayfada öne çıkar'),
                    TextInput::make('slug')->label('Adres (slug)')->unique(ArchiveItem::class, 'slug', ignoreRecord: true),
                ]),
            ]),
        ];
    }
}
