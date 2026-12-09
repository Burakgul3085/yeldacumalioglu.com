<?php

namespace App\Mail;

use App\Models\Subscriber;
use App\Support\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bülten çift onayı: bağlantıya tıklanınca abonelik başlar */
class ConfirmSubscription extends Mailable
{
    public function __construct(public Subscriber $subscriber)
    {
        $this->locale($subscriber->locale ?: 'tr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.confirm.subject'));
    }

    public function content(): Content
    {
        $locale = $this->subscriber->locale ?: 'tr';

        return new Content(markdown: 'mail.confirm-subscription', with: [
            'url' => lroute('newsletter.confirm', ['token' => $this->subscriber->token], $locale),
            'site' => MailSettings::fromName(),
        ]);
    }
}
