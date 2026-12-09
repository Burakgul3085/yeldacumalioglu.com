<?php

namespace App\Mail;

use App\Models\MessageReply;
use App\Support\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Panelden yazılan yanıt: gönderene, altında kendi mesajıyla birlikte gider */
class MessageReplyMail extends Mailable
{
    public function __construct(public MessageReply $reply)
    {
        $this->locale($reply->message->locale ?: 'tr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reply->subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.message-reply', with: [
            'r' => $this->reply,
            'm' => $this->reply->message,
            'site' => MailSettings::fromName(),
        ]);
    }
}
