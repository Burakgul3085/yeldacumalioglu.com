<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Alınmış yedekler</x-slot>
        <x-slot name="description">Sunucuda her gece veritabanı ve yüklenen dosyalar otomatik yedeklenir; son 14 günün yedeği saklanır.</x-slot>

        @php($backups = $this->getBackups())

        @if (empty($backups))
            <p style="opacity:.7">Henüz yedek yok.</p>
        @else
            <table style="width:100%;border-collapse:collapse;font-size:14px">
                <thead>
                    <tr style="text-align:left;opacity:.6">
                        <th style="padding:8px 4px">Dosya</th><th>Tarih</th><th>Boyut</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($backups as $b)
                        <tr style="border-top:1px solid rgba(127,127,127,.2)">
                            <td style="padding:10px 4px">{{ $b['name'] }}</td>
                            <td>{{ $b['date']->format('d.m.Y H:i') }}</td>
                            <td>{{ $b['size'] }}</td>
                            <td style="text-align:right;white-space:nowrap">
                                <x-filament::button size="xs" color="gray" icon="heroicon-o-arrow-down-tray" wire:click="download({{ \Illuminate\Support\Js::from($b['path']) }})">İndir</x-filament::button>
                                <x-filament::button size="xs" color="danger" icon="heroicon-o-trash" wire:click="delete({{ \Illuminate\Support\Js::from($b['path']) }})" wire:confirm="Bu yedek kalıcı olarak silinecek. Emin misiniz?">Sil</x-filament::button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
