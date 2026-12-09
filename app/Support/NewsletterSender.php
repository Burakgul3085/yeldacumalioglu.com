<?php

namespace App\Support;

use App\Jobs\SendNewsletterDelivery;
use App\Models\Newsletter;
use Illuminate\Support\Facades\DB;

/**
 * Bülten gönderimi: alıcı listesi o anda sabitlenir, her alıcı ayrı iş olarak kuyruğa girer.
 * Gmail'in hız sınırına takılmamak için gönderimler birkaç saniye arayla yapılır;
 * Gmail hesapları günde yaklaşık 500 e-posta gönderebilir.
 */
class NewsletterSender
{
    public const SECONDS_BETWEEN = 3;

    public const GMAIL_DAILY_LIMIT = 500;

    /** @return int alıcı sayısı */
    public static function start(Newsletter $newsletter): int
    {
        if (! $newsletter->isDraft()) {
            return 0;
        }

        $ids = DB::transaction(function () use ($newsletter) {
            $now = now();
            $rows = $newsletter->audienceQuery()->get(['id', 'email'])
                ->map(fn ($s) => ['newsletter_id' => $newsletter->id, 'subscriber_id' => $s->id, 'email' => $s->email, 'created_at' => $now, 'updated_at' => $now]);
            foreach ($rows->chunk(500) as $chunk) {
                DB::table('newsletter_deliveries')->insertOrIgnore($chunk->all());
            }
            $count = $newsletter->deliveries()->count();
            $newsletter->update(['status' => $count ? 'sending' : 'sent', 'recipients_count' => $count, 'sent_at' => now()]);

            return $newsletter->deliveries()->whereNull('sent_at')->whereNull('error')->pluck('id');
        });

        static::dispatch($ids->all());

        return count($ids);
    }

    /** Gönderilemeyenleri yeniden dener (gidenlere tekrar gitmez) */
    public static function retryFailed(Newsletter $newsletter): int
    {
        $ids = DB::transaction(function () use ($newsletter) {
            $failed = $newsletter->deliveries()->whereNotNull('error')->whereNull('sent_at')->pluck('id');
            if ($failed->isEmpty()) {
                return $failed;
            }
            $newsletter->deliveries()->whereKey($failed)->update(['error' => null]);
            $newsletter->update(['status' => 'sending', 'failed_count' => max(0, $newsletter->failed_count - $failed->count())]);

            return $failed;
        });

        static::dispatch($ids->all());

        return count($ids);
    }

    protected static function dispatch(array $ids): void
    {
        foreach (array_values($ids) as $i => $id) {
            SendNewsletterDelivery::dispatch($id)->delay(now()->addSeconds($i * self::SECONDS_BETWEEN));
        }
    }
}
