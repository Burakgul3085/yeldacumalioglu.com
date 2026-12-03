@php
    /** @var \App\Models\ArchiveItem $record */
    $media = $record->getMedia('files')->first();
    $thumb = $media && $media->hasGeneratedConversion('thumb')
        ? $media->getTemporaryUrl(now()->addMinutes(30), 'thumb')
        : null;
    $count = $record->getMedia('files')->count();
@endphp
<div style="position:relative;width:64px;height:48px;border-radius:6px;overflow:hidden;background:#f1ece2;display:grid;place-items:center">
    @if ($thumb)
        <img src="{{ $thumb }}" alt="" style="width:100%;height:100%;object-fit:cover">
    @else
        <x-filament::icon icon="{{ match ($record->type) { 'document', 'letter' => 'heroicon-o-document-text', 'clipping' => 'heroicon-o-newspaper', 'video' => 'heroicon-o-film', 'audio' => 'heroicon-o-musical-note', 'award' => 'heroicon-o-trophy', default => 'heroicon-o-photo' } }}" style="width:22px;height:22px;color:#a8864a" />
    @endif
    @if ($count > 1)
        <span style="position:absolute;right:3px;bottom:3px;background:rgba(0,0,0,.65);color:#fff;font-size:10px;padding:0 5px;border-radius:8px">{{ $count }}</span>
    @endif
</div>
