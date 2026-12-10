<?php

namespace App\Mail;

use App\Support\Agenda\Occurrence;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Ajanda hatırlatıcısı: yalnızca kaydın sahibine gider. */
class AgendaReminderMail extends Mailable
{
    use Queueable;

    public function __construct(public Occurrence $occurrence, public string $reminder) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Hatırlatma: '.$this->occurrence->entry->title.' — '.self::whenLabel($this->occurrence));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.agenda-reminder', with: [
            'o' => $this->occurrence,
            'e' => $this->occurrence->entry,
            'lead' => self::lead($this->occurrence, $this->reminder),
            'url' => url('/yonetim/ajanda?gun='.$this->occurrence->date->toDateString()),
        ]);
    }

    /** "Bugün 14.30", "Yarın, tüm gün", "18 Aralık Cuma 10.00" */
    public static function whenLabel(Occurrence $o): string
    {
        $today = now()->startOfDay();
        $day = match (true) {
            $o->date->isSameDay($today) => 'Bugün',
            $o->date->isSameDay($today->copy()->addDay()) => 'Yarın',
            default => $o->date->locale('tr')->translatedFormat('j F l'),
        };

        return $day.($o->isAllDay() ? ', tüm gün' : ' '.$o->startsAt()->format('H.i'));
    }

    public static function lead(Occurrence $o, string $reminder): string
    {
        return match ($reminder) {
            'at' => 'Şimdi başlıyor.',
            '15m' => '15 dakika sonra başlıyor.',
            '1h' => '1 saat sonra başlıyor.',
            '1d' => $o->isAllDay() ? 'Yarın ajandanızda.' : 'Yarın bu saatte ajandanızda.',
            '1w' => 'Bir hafta sonra ajandanızda.',
            default => $o->isAllDay() ? 'Bugün ajandanızda.' : 'Bugün '.$o->startsAt()->format('H.i').'’te ajandanızda.',
        };
    }
}
