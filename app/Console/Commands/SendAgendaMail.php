<?php

namespace App\Console\Commands;

use App\Mail\AgendaDigestMail;
use App\Mail\AgendaReminderMail;
use App\Models\AgendaEntry;
use App\Models\User;
use App\Support\Agenda\Calendar;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Ajanda e-postaları (zamanlayıcı her dakika çalıştırır):
 *  - zamanı gelen hatırlatıcılar; her biri yalnızca bir kez gider (agenda_reminders_sent),
 *    sunucu bir süre kapalı kaldıysa son 6 saatte kaçanlar gecikmeli gönderilir;
 *  - sabah özeti: 08.00'den sonra (öğlene kadar) günde bir kez, o gün kayıt varsa.
 */
class SendAgendaMail extends Command
{
    protected $signature = 'agenda:send';

    protected $description = 'Ajanda hatırlatıcılarını ve sabah özetini e-postayla gönderir';

    public const CATCH_UP_HOURS = 6;

    public const DIGEST_FROM = '08:00';

    public const DIGEST_UNTIL = '12:00';

    public function handle(): int
    {
        $now = CarbonImmutable::now()->startOfMinute()->addSeconds(59);
        $sent = $this->reminders($now) + $this->digests($now);
        if ($sent > 0) {
            $this->info($sent.' ajanda e-postası gönderildi.');
        }

        return self::SUCCESS;
    }

    protected function reminders(CarbonImmutable $now): int
    {
        $sent = 0;
        $users = User::query()->where('is_active', true)
            ->whereIn('id', AgendaEntry::query()->whereNotNull('reminders')->select('user_id'))
            ->get();

        foreach ($users as $user) {
            // 1 hafta önceki hatırlatıcılar için bir hafta ilerisi de açılır
            $occurrences = Calendar::between($user, $now->subDay(), $now->addDays(8));

            foreach ($occurrences as $o) {
                if ($o->isDone()) {
                    continue;
                }
                foreach ($o->fireTimes() as $key => $fireAt) {
                    if ($fireAt->greaterThan($now)
                        || $fireAt->lessThan($now->subHours(self::CATCH_UP_HOURS))
                        || $fireAt->lessThan($o->entry->updated_at->copy()->startOfMinute())) {
                        continue; // henüz zamanı gelmedi, çok eski ya da kayıt bu andan sonra kuruldu
                    }
                    $sent += $this->sendOnce($user, $o, $key, $fireAt) ? 1 : 0;
                }
            }
        }

        return $sent;
    }

    protected function sendOnce(User $user, $o, string $key, CarbonImmutable $fireAt): bool
    {
        try {
            $id = DB::table('agenda_reminders_sent')->insertGetId([
                'agenda_entry_id' => $o->entry->getKey(),
                'fire_at' => $fireAt->toDateTimeString(),
                'sent_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return false; // daha önce gönderildi
        }

        try {
            Mail::to($user->email, $user->name)->send(new AgendaReminderMail($o, $key));

            return true;
        } catch (Throwable $e) {
            DB::table('agenda_reminders_sent')->where('id', $id)->delete(); // bir sonraki dakika yeniden denenir
            report($e);

            return false;
        }
    }

    protected function digests(CarbonImmutable $now): int
    {
        $today = $now->startOfDay();
        if ($now->format('H:i') < self::DIGEST_FROM || $now->format('H:i') >= self::DIGEST_UNTIL) {
            return 0;
        }

        $sent = 0;
        $users = User::query()->where('is_active', true)->where('agenda_digest', true)
            ->where(fn ($q) => $q->whereNull('agenda_digest_sent_on')->orWhere('agenda_digest_sent_on', '<', $today->toDateString()))
            ->get();

        foreach ($users as $user) {
            $todays = Calendar::onDay($user, $today)->reject->isDone()->values();
            $user->forceFill(['agenda_digest_sent_on' => $today->toDateString()])->save();
            if ($todays->isEmpty()) {
                continue; // boş gün için e-posta gitmez
            }
            $upcoming = Calendar::between($user, $today->addDay(), $today->addDays(3))->reject->isDone()->values();

            try {
                Mail::to($user->email, $user->name)->send(new AgendaDigestMail($user, $today, $todays, $upcoming));
                $sent++;
            } catch (Throwable $e) {
                $user->forceFill(['agenda_digest_sent_on' => null])->save();
                report($e);
            }
        }

        return $sent;
    }
}
