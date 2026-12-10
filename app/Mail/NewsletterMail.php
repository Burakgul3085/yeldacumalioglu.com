<?php

namespace App\Mail;

use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\MailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;

/** Bülten e-postası: her aboneye kendi "abonelikten ayrıl" bağlantısıyla */
class NewsletterMail extends Mailable
{
    public function __construct(public Newsletter $newsletter, public ?Subscriber $subscriber = null)
    {
        $this->locale($subscriber?->locale ?: 'tr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->newsletter->subject);
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->unsubscribeUrl() ? ['List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>'] : []);
    }

    public function content(): Content
    {
        $html = static::emailHtml((string) safe_html($this->newsletter->body));
        $locale = $this->subscriber?->locale ?: 'tr';

        return new Content(markdown: 'mail.newsletter', with: [
            'title' => $this->newsletter->subject,
            'date' => ($this->newsletter->sent_at ?? now())->locale($locale)->translatedFormat('F Y'),
            'preheader' => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html)))), 130),
            'html' => $html,
            'web' => $locale === 'en' ? url('/en') : url('/'),
            'site' => MailSettings::fromName(),
            'unsubscribe' => $this->unsubscribeUrl(),
        ]);
    }

    protected function unsubscribeUrl(): ?string
    {
        return $this->subscriber
            ? lroute('newsletter.unsubscribe', ['token' => $this->subscriber->token], $this->subscriber->locale ?: 'tr')
            : null;
    }

    /** Editörden gelen HTML: görsel/bağlantı adresleri e-postada çalışsın diye tam adrese çevrilir */
    public static function emailHtml(string $html): string
    {
        $base = rtrim(config('app.url'), '/');

        $html = preg_replace_callback('/\b(src|href)="(\/(?!\/)[^"]*)"/i', fn ($m) => $m[1].'="'.$base.$m[2].'"', $html);

        return preg_replace('/<img\b(?![^>]*\bstyle=)/i', '<img style="max-width:100%;height:auto"', $html);
    }
}
