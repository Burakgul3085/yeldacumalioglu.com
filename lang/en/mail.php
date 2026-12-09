<?php

return [
    'contact_received' => [
        'subject' => 'We have received your message',
        'greeting' => 'Dear :name,',
        'line' => 'Your message sent on :date has reached us. We will get back to you as soon as possible.',
        'topic' => 'Topic: :topic',
        'note' => 'This email was sent automatically because you filled in the contact form on our website. If you did not, please ignore this email.',
        'signoff' => 'Kind regards,',
    ],
    'reply' => [
        'original' => 'Your message of :date:',
        'note' => 'You can write to us directly by replying to this email.',
    ],
    'confirm' => [
        'subject' => 'Please confirm your newsletter subscription',
        'greeting' => 'Hello,',
        'line' => 'To subscribe to the :site newsletter, please confirm your email address.',
        'button' => 'Confirm my subscription',
        'note' => 'If you did not request this, you do not need to do anything; you will not receive the newsletter unless you confirm.',
    ],
    'newsletter' => [
        'footer' => 'You are receiving this email because you subscribed to the :site newsletter.',
        'unsubscribe' => 'Unsubscribe',
    ],
];
