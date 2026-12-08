<?php

// Filament çevirisinin üstüne yazılır (yalnızca değişen anahtarlar):
// ":label Oluştur" → "kitap Oluştur" gibi bozuk büyük/küçük harf veriyordu.
return [
    'single' => [
        'label' => 'Yeni :label',
    ],
];
