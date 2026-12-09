<?php

use App\Support\Uploads;

/*
 * Yalnızca dosya sınırı değiştirildi; diğer Media Library ayarları paketin
 * varsayılanlarından gelir (anahtar bazında birleşir).
 *
 * Varsayılan 10 MB sınırı, kitap kapağı / etkinlik fotoğrafı / arşiv dosyası gibi
 * alanlarda 10 MB üstü dosyaların kaydını "dosya çok büyük" hatasıyla bozuyordu.
 */
return [
    'max_file_size' => Uploads::MAX_KB * 1024,
];
