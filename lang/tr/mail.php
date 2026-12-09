<?php

// Ziyaretçilere giden e-postalar (iletişim, bülten). Panel içi e-postalar yalnızca Türkçedir.
return [
    'contact_received' => [
        'subject' => 'Mesajınız bize ulaştı',
        'greeting' => 'Sayın :name,',
        'line' => ':date tarihinde gönderdiğiniz mesaj bize ulaştı. En kısa sürede size dönüş yapacağız.',
        'topic' => 'Konu: :topic',
        'note' => 'Bu e-posta, sitemizdeki iletişim formunu doldurduğunuz için otomatik olarak gönderildi. Formu siz doldurmadıysanız bu e-postayı dikkate almayın.',
        'signoff' => 'Saygılarımızla,',
    ],
    'reply' => [
        'original' => ':date tarihli mesajınız:',
        'note' => 'Bu e-postayı yanıtlayarak bize doğrudan yazabilirsiniz.',
    ],
    'confirm' => [
        'subject' => 'Bülten aboneliğinizi onaylayın',
        'greeting' => 'Merhaba,',
        'line' => ':site bültenine abone olmak için e-posta adresinizi onaylamanız yeterli.',
        'button' => 'Aboneliğimi onayla',
        'note' => 'Bu isteği siz yapmadıysanız hiçbir şey yapmanıza gerek yok; onaylanmadıkça size bülten gönderilmez.',
    ],
    'newsletter' => [
        'footer' => 'Bu e-postayı :site bültenine abone olduğunuz için aldınız.',
        'unsubscribe' => 'Abonelikten ayrılın',
    ],
];
