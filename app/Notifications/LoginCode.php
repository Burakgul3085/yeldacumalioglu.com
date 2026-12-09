<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;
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
        $site = (string) (setting('general.site_name') ?: 'Yelda Cumalıoğlu');

        return (new MailMessage)
            ->subject("Giriş kodunuz: {$this->code}")
            ->greeting('Merhaba '.($notifiable->name ?? '').',')
            ->line("{$site} yönetim paneline giriş için doğrulama kodunuz:")
            ->line(new HtmlString('<p style="font-size:30px;letter-spacing:8px;font-weight:700;text-align:center;margin:18px 0">'.e($this->code).'</p>'))
            ->line("Kod {$this->codeExpiryMinutes} dakika geçerlidir ve yalnızca bir kez kullanılabilir. Kodu girdiğiniz tarayıcı 30 gün boyunca hatırlanır.")
            ->line('Bu girişi siz yapmadıysanız şifreniz başkasının elinde olabilir: panel şifrenizi hemen değiştirin. Bu kodu kimseyle paylaşmayın.')
            ->salutation($site);
    }
}
