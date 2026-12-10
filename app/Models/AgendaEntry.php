<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ajanda kaydı. Yalnızca sahibine görünür (işlem günlüğüne de yazılmaz).
 * Tekrarlı kayıtların günleri App\Support\Agenda\Calendar ile açılır.
 */
class AgendaEntry extends Model
{
    public const COLORS = [
        'wine' => ['label' => 'Bordo', 'hex' => '#6E1A1F'],
        'gold' => ['label' => 'Altın', 'hex' => '#A8864A'],
        'sage' => ['label' => 'Yeşil', 'hex' => '#56704F'],
        'ink' => ['label' => 'Mavi', 'hex' => '#3E5873'],
        'stone' => ['label' => 'Gri', 'hex' => '#847969'],
    ];

    public const REPEATS = [
        'none' => 'Tekrar yok',
        'daily' => 'Her gün',
        'weekly' => 'Her hafta',
        'monthly' => 'Her ay',
        'yearly' => 'Her yıl',
    ];

    /** Saatli kayıtlarda hatırlatıcılar */
    public const TIMED_REMINDERS = [
        'at' => 'Tam zamanında',
        '15m' => '15 dakika önce',
        '1h' => '1 saat önce',
        'morning' => 'O gün sabah 09.00',
        '1d' => '1 gün önce',
        '1w' => '1 hafta önce',
    ];

    /** Tüm gün kayıtlarda hatırlatıcılar (saat 09.00'da) */
    public const ALLDAY_REMINDERS = [
        'morning' => 'O gün sabah 09.00',
        '1d' => '1 gün önce, 09.00',
        '1w' => '1 hafta önce, 09.00',
    ];

    public const MORNING = '09:00';

    protected $fillable = [
        'title', 'notes', 'starts_on', 'start_time', 'end_time', 'color',
        'repeat', 'repeat_until', 'reminders', 'done_dates',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'repeat_until' => 'date',
            'reminders' => 'array',
            'done_dates' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, ?User $user): Builder
    {
        return $query->where('user_id', $user?->getKey() ?? 0);
    }

    public function isAllDay(): bool
    {
        return blank($this->start_time);
    }

    public function isRepeating(): bool
    {
        return $this->repeat !== 'none' && array_key_exists($this->repeat, self::REPEATS);
    }

    public function hex(): string
    {
        return self::COLORS[$this->color]['hex'] ?? self::COLORS['wine']['hex'];
    }

    public function isDoneOn(Carbon|string $date): bool
    {
        $day = $date instanceof Carbon ? $date->toDateString() : $date;

        return in_array($day, $this->done_dates ?? [], true);
    }

    public function startTime(): ?string
    {
        return $this->start_time ? substr($this->start_time, 0, 5) : null;
    }

    public function endTime(): ?string
    {
        return $this->end_time ? substr($this->end_time, 0, 5) : null;
    }

    /** Geçerli hatırlatıcılar (kaydın saatli / tüm gün oluşuna göre) */
    public function activeReminders(): array
    {
        $allowed = $this->isAllDay() ? self::ALLDAY_REMINDERS : self::TIMED_REMINDERS;

        return array_values(array_intersect(array_keys($allowed), (array) ($this->reminders ?? [])));
    }

    /** Notun güvenli HTML'i: yalnızca biçim etiketleri, öznitelik yok */
    public function notesHtml(): string
    {
        return self::safeHtml($this->notes);
    }

    public static function safeHtml(?string $html): string
    {
        if (blank($html)) {
            return '';
        }
        $clean = strip_tags((string) $html, '<p><br><strong><b><em><i><u><s><ul><ol><li><h2><h3><blockquote>');
        $clean = (string) preg_replace('/<(\/?)(p|br|strong|b|em|i|u|s|ul|ol|li|h2|h3|blockquote)\b[^>]*>/i', '<$1$2>', $clean);

        return trim($clean);
    }

    /** Notun düz metni (önizleme satırları ve arama için) */
    public function notesText(): string
    {
        $text = str_replace(['</p>', '<br>'], ' ', str_replace('</li>', ' · ', (string) $this->notes));
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES)));

        return trim(preg_replace('/(\s·)+$/u', '', $text));
    }
}
