<?php

namespace App\Mail;

use App\Models\Message;
use App\Support\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * İletişim formunu dolduran kişiye "mesajınız ulaştı" e-postası.
 * Mesajın metni bilerek tekrar edilmez: form, başkasının adresine istenmeyen içerik yollamak için
 * kullanılamasın.
 */
class ContactReceived extends Mailable
{
    public function __construct(public Message $message)
    {
        $this->locale($message->locale ?: 'tr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.contact_received.subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact-received', with: [
            'm' => $this->message,
            'site' => MailSettings::fromName(),
        ]);
    }
}
