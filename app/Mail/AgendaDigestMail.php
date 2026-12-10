<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Agenda\Occurrence;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Sabah özeti: bugünün kayıtları ve önümüzdeki birkaç günün kısa listesi. */
class AgendaDigestMail extends Mailable
{
    use Queueable;

    /**
     * @param  Collection<int, Occurrence>  $today
     * @param  Collection<int, Occurrence>  $upcoming
     */
    public function __construct(
        public User $user,
        public CarbonImmutable $day,
        public Collection $today,
        public Collection $upcoming,
    ) {}

    public function envelope(): Envelope
    {
        $n = $this->today->count();

        return new Envelope(subject: 'Bugün ajandanızda '.$n.' kayıt var — '.$this->day->locale('tr')->translatedFormat('j F l'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.agenda-digest', with: [
            'day' => $this->day,
            'today' => $this->today,
            'upcomingDays' => $this->upcoming->groupBy(fn ($o) => $o->date->toDateString()),
            'name' => strtok((string) $this->user->name, ' ') ?: $this->user->name,
            'url' => url('/yonetim/ajanda'),
        ]);
    }
}
