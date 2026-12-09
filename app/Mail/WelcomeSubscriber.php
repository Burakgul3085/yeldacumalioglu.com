<?php

namespace App\Mail;

use App\Models\Subscriber;
use App\Support\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** Bülten aboneliği onaylanınca giden "hoş geldiniz" e-postası */
class WelcomeSubscriber extends Mailable
{
    public function __construct(public Subscriber $subscriber)
    {
        $this->locale($subscriber->locale ?: 'tr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.welcome.subject'));
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>']);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.welcome-subscriber', with: [
            'site' => MailSettings::fromName(),
            'unsubscribe' => $this->unsubscribeUrl(),
        ]);
    }

    protected function unsubscribeUrl(): string
    {
        return lroute('newsletter.unsubscribe', ['token' => $this->subscriber->token], $this->subscriber->locale ?: 'tr');
    }
}
