{{-- Arşiv kartları: tarihe göre sıralı ızgara (yıl her kartın künyesinde) --}}
<div class="ar-grid">
    @foreach ($items as $item)
        <x-archive-card :item="$item" :token="$token ?? null" style="--k: {{ $loop->index % 3 }}" />
    @endforeach
</div>
