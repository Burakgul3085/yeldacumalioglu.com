@php
    /** @var \App\Models\ArchiveCollection $record */
    $src = $record->coverUrl('thumb');
@endphp
<div style="width:72px;height:54px;border-radius:8px;overflow:hidden;background:#5a1f23;display:grid;place-items:center">
    @if ($src)
        <img src="{{ $src }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover">
    @else
        <x-filament::icon icon="heroicon-o-photo" style="width:22px;height:22px;color:#d9bf8c" />
    @endif
</div>
