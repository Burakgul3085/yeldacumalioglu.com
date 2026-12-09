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
<div style="position:relative;width:100%;aspect-ratio:4/3;border-radius:10px;overflow:hidden;background:#f1ece2;display:grid;place-items:center;margin-bottom:4px">
    @if ($src)
        {{-- fotoğraf kırpılmadan tamamı görünür; kalan boşluğu aynı fotoğrafın bulanık, soluk hâli doldurur --}}
        <img src="{{ $src }}" alt="" aria-hidden="true" loading="lazy" style="position:absolute;inset:-12px;width:calc(100% + 24px);height:calc(100% + 24px);object-fit:cover;filter:blur(14px) saturate(.9);opacity:.55">
        <img src="{{ $src }}" alt="" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;object-fit:contain">
    @else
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
