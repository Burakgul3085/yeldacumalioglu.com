<?php

use App\Support\Uploads;

/*
 * Yalnızca geçici yükleme ayarı değiştirildi; diğer Livewire ayarları paketin
 * varsayılanlarından gelir (anahtar bazında birleşir).
 *
 * Panele yüklenen her dosya önce buradan geçer. Varsayılan 12 MB sınırı, alanların
 * kendi sınırlarından (fotoğraf 30, PDF 100, video 150 MB) önce devreye girip
 * büyük dosyaları reddediyordu. Tür bazlı sınırı alanların kendisi uygular.
 */
return [
    'temporary_file_upload' => [
        // geçici yüklemeler dışarıdan erişilemeyen yerel diskte durur (varsayılan "public" diskiydi:
        // yarıda kalan yüklemeler /storage/livewire-tmp/… adresinden açılabiliyordu)
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 'local'),
        'rules' => ['required', 'file', 'max:'.Uploads::MAX_KB],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        // büyük videolar yavaş bağlantıda dakikalar sürebilir (varsayılan 5 dk)
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
