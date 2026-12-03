<?php

namespace App\Mail;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewContactMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Message $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->message->email, $this->message->name)],
            subject: 'Siteden yeni mesaj'.($this->message->topic ? ' — '.$this->message->topic : '').': '.$this->message->name,
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact', with: ['m' => $this->message]);
    }
}
