<?php

namespace App\Jobs;

use App\Mail\NewsletterMail;
use App\Models\NewsletterDelivery;
use App\Support\MailSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Bültenin bir aboneye gönderimi. Hata kendi kaydına yazılır; panelden yeniden denenebilir. */
class SendNewsletterDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        $delivery = NewsletterDelivery::with(['newsletter', 'subscriber'])->find($this->deliveryId);
        if (! $delivery || $delivery->sent_at || $delivery->error || ! $delivery->newsletter) {
            return;
        }
        $newsletter = $delivery->newsletter;
        $sub = $delivery->subscriber;

        if (! $sub || $sub->status() !== 'active') {
            $this->finish($delivery, 'Gönderilmedi: kişi abonelikten ayrılmış.');

            return;
        }

        try {
            MailSettings::apply();
            Mail::to($delivery->email)->send(new NewsletterMail($newsletter, $sub));
            $this->finish($delivery, null);
        } catch (Throwable $e) {
            report($e);
            $this->finish($delivery, MailSettings::explain($e));
        }
    }

    protected function finish(NewsletterDelivery $delivery, ?string $error): void
    {
        DB::transaction(function () use ($delivery, $error) {
            $delivery->update($error ? ['error' => $error] : ['sent_at' => now()]);
            $delivery->newsletter()->increment($error ? 'failed_count' : 'sent_count');
        });

        $n = $delivery->newsletter->fresh();
        if ($n->status === 'sending' && $n->pendingCount() === 0) {
            $n->update(['status' => 'sent', 'sent_at' => $n->sent_at ?? now()]);
        }
    }
}
