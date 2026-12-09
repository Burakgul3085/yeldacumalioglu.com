@php
    /** @var \App\Models\ArchiveItem $record */
    $files = $record->getMedia('files');
    $media = $files->first(fn ($m) => $m->hasGeneratedConversion('medium'));
    $src = $media ? $record->fileUrl($media, 'medium') : null;
    $icon = match ($record->type) {
        'video' => 'heroicon-o-film', 'audio' => 'heroicon-o-musical-note', 'photo' => 'heroicon-o-photo',
        default => 'heroicon-o-document-text',
    };
    $isCover = isset($coverId) && $coverId === $record->id;
@endphp
{{--
    Fotoğraf kırpılmaz ve arkasında dolgu yoktur: kendi oranında, 210 px yüksekliğindeki alana sığacak kadar
    küçülür (dikey fotoğraf boydan, yatay fotoğraf enine sığar). Kartlar eşit boyda kalsın diye alan sabittir.
    Etiketler (Kapak, Sitede gizli, dosya sayısı) fotoğrafın kendi köşelerine oturur.
--}}
<div style="height:210px;display:flex;align-items:center;justify-content:center;margin-bottom:4px">
    @if ($src)
    <div style="position:relative;max-width:100%">
        <img src="{{ $src }}" alt="" loading="lazy" style="display:block;width:auto;height:auto;max-width:100%;max-height:210px;border-radius:8px;box-shadow:0 1px 4px rgba(30,20,10,.16)">
    @else
    <div style="position:relative;width:100%;height:100%;border-radius:10px;background:#f1ece2;display:grid;place-items:center">
        <x-filament::icon :icon="$icon" style="width:34px;height:34px;color:#a8864a" />
    @endif

        <div style="position:absolute;left:8px;top:8px;display:flex;gap:6px">
            @if ($isCover)
                <span style="background:#a8864a;color:#fff;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px">Kapak</span>
            @endif
            @if ($record->visibility === 'private')
                <span style="background:rgba(20,18,16,.78);color:#fff;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px">Sitede gizli</span>
            @endif
        </div>
        @if ($src && in_array($record->type, ['video', 'audio', 'document'], true))
            <span style="position:absolute;right:8px;bottom:8px;background:rgba(20,18,16,.72);border-radius:999px;padding:5px;display:grid">
                <x-filament::icon :icon="$icon" style="width:16px;height:16px;color:#fff" />
            </span>
        @endif
        @if ($files->count() > 1)
            <span style="position:absolute;right:8px;top:8px;background:rgba(20,18,16,.72);color:#fff;font-size:11px;padding:1px 7px;border-radius:999px">{{ $files->count() }} dosya</span>
        @endif
    </div>
</div>
