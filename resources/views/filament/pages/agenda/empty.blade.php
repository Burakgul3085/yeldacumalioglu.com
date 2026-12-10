<div class="yc-ag-empty">
    <svg class="yc-ag-empty-art" viewBox="0 0 64 64" aria-hidden="true"><path d="M14 10h30l8 8v36H14z" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M44 10v8h8M21 28h22M21 35h22M21 42h14" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
    <p class="yc-ag-empty-text">{{ $text }}</p>
    <x-filament::button size="sm" color="gray" icon="heroicon-m-plus" wire:click="mountAction('createEntry', {{ \Illuminate\Support\Js::from(['date' => $date]) }})">Kayıt ekle</x-filament::button>
</div>
