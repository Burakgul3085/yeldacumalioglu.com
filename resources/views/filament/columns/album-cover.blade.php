@php
    /** @var \App\Models\ArchiveCollection $record */
    $src = $record->coverUrl('thumb');
@endphp
{{-- kapak kırpılmaz: fotoğraf kendi oranında, 96×64'lük alana sığacak kadar küçülür; arkasında dolgu yok --}}
<div style="width:96px;height:64px;display:flex;align-items:center;justify-content:center">
    @if ($src)
        <img src="{{ $src }}" alt="" style="display:block;width:auto;height:auto;max-width:96px;max-height:64px;border-radius:6px;box-shadow:0 1px 3px rgba(30,20,10,.18)">
    @else
        <span style="width:64px;height:64px;border-radius:8px;background:#5a1f23;display:grid;place-items:center">
            <x-filament::icon icon="heroicon-o-photo" style="width:22px;height:22px;color:#d9bf8c" />
        </span>
    @endif
</div>
