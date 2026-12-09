<?php

namespace App\Notifications;

use App\Support\MailBrand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Panel girişi doğrulama kodu. Kuyruğa atılmaz: kod hemen gitmeli; gönderilemezse giriş ekranı
 * bunu o anda bildirir (kuyruk işçisi durmuş olsa bile).
 */
class LoginCode extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        public string $code,
        public int $codeExpiryMinutes,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Giriş kodunuz: {$this->code}")
            ->markdown('mail.login-code', [
                'code' => $this->code,
                'minutes' => $this->codeExpiryMinutes,
                'name' => (string) ($notifiable->name ?? ''),
                'site' => MailBrand::siteName(),
            ]);
    }
}
