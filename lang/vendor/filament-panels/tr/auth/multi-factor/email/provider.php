<?php

// Filament'in Türkçe metinlerinden yalnızca değiştirilenler (gerisi paketten gelir).
// Kod ekranında açıklama zaten üstte yazdığı için alan etiketi kısa tutuldu.
return [
    'login_form' => [
        'code' => [
            'label' => 'Doğrulama kodu',
            'actions' => [
                'resend' => [
                    'label' => 'Yeni kod gönder',
                ],
            ],
            'messages' => [
                'invalid' => 'Kod doğru değil ya da süresi dolmuş. Lütfen yeniden deneyin.',
            ],
        ],
    ],
];
