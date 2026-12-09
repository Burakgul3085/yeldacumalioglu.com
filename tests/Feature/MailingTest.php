<?php

namespace Tests\Feature;

use App\Filament\Resources\Messages\ManageMessages;
use App\Filament\Resources\Newsletters\CreateNewsletter;
use App\Filament\Resources\Newsletters\EditNewsletter;
use App\Mail\ConfirmSubscription;
use App\Mail\ContactReceived;
use App\Mail\MessageReplyMail;
use App\Mail\NewContactMessage;
use App\Mail\NewsletterMail;
use App\Mail\WelcomeSubscriber;
use App\Models\Message;
use App\Models\Newsletter;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\LoginCode;
use App\Support\MailSettings;
use App\Support\NewsletterSender;
use Database\Seeders\RoleSeeder;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Site e-postasının kullanıldığı yerler: iletişim formu (bize bildirim + gönderene teşekkür),
 * panelden yanıt, çift onaylı bülten aboneliği ve toplu bülten gönderimi.
 */
class MailingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel('admin');
        Mail::fake();
    }

    private function mailReady(): void
    {
        MailSettings::store('site@gmail.com', 'Yelda Cumalıoğlu', 'abcdefghijklmnop');
        MailSettings::markVerified();
    }

    private function admin(): User
    {
        $u = User::create(['name' => 'Yelda', 'email' => 'yonetici@example.test', 'password' => 'Gizli-sifre-1', 'is_active' => true]);
        $u->assignRole('super-admin');

        return $u;
    }

    private function sub(string $email, string $state = 'active', string $locale = 'tr'): Subscriber
    {
        return Subscriber::create([
            'email' => $email, 'locale' => $locale, 'consent_at' => now(),
            'confirmed_at' => $state === 'pending' ? null : now(),
            'unsubscribed_at' => $state === 'left' ? now() : null,
        ]);
    }

    public function test_contact_form_notifies_us_and_thanks_the_sender_once_an_hour(): void
    {
        $this->mailReady();
        $form = ['name' => 'Ayşe Okur', 'email' => 'ayse@example.test', 'body' => 'Merhaba, bir röportaj talebim var.', 'consent' => '1'];

        $this->post(lroute('contact.send'), $form)->assertRedirect();

        Mail::assertSent(NewContactMessage::class, fn ($m) => $m->hasTo('site@gmail.com'));
        Mail::assertSent(ContactReceived::class, fn ($m) => $m->hasTo('ayse@example.test') && $m->locale === 'tr');
        $this->assertDatabaseCount('messages', 1);

        // aynı adrese saatte bir teşekkür (form başkasına e-posta yağdırmak için kullanılamaz)
        $this->post(lroute('contact.send'), $form)->assertRedirect();
        Mail::assertSent(NewContactMessage::class, 2);
        Mail::assertSent(ContactReceived::class, 1);

        // teşekkür e-postası mesajın metnini tekrar etmez
        $html = (new ContactReceived(Message::first()))->render();
        $this->assertStringContainsString('Ayşe Okur', $html);
        $this->assertStringNotContainsString('röportaj talebim', $html);
    }

    public function test_contact_form_without_site_mail_sends_no_thank_you(): void
    {
        $this->post(lroute('contact.send'), ['name' => 'A', 'email' => 'a@example.test', 'body' => 'Yeterince uzun bir mesaj.', 'consent' => '1']);
        Mail::assertNotSent(ContactReceived::class);
    }

    public function test_reply_from_panel_is_emailed_and_kept_with_the_message(): void
    {
        $this->mailReady();
        $this->actingAs($this->admin());
        $msg = Message::create(['name' => 'Ayşe', 'email' => 'ayse@example.test', 'body' => 'Kitabınız ne zaman çıkıyor?', 'locale' => 'tr', 'topic' => 'Diğer']);

        Livewire::test(ManageMessages::class)
            ->callTableAction('reply', $msg, data: ['subject' => 'Yanıt: Diğer', 'body' => "Sayın Ayşe,\n\nKitap mart ayında çıkıyor."])
            ->assertHasNoTableActionErrors();

        Mail::assertSent(MessageReplyMail::class, function (MessageReplyMail $m) {
            $html = $m->render();

            return $m->hasTo('ayse@example.test') && $m->envelope()->subject === 'Yanıt: Diğer'
                && str_contains($html, 'Kitap mart ayında çıkıyor.') && str_contains($html, 'Kitabınız ne zaman çıkıyor?');
        });
        $msg->refresh();
        $this->assertNotNull($msg->replied_at);
        $this->assertNotNull($msg->read_at);
        $this->assertNotNull($msg->replies()->first()->sent_at);
    }

    public function test_newsletter_signup_is_confirmed_by_email_and_unsubscribe_needs_a_click(): void
    {
        $this->mailReady();

        $this->post(lroute('newsletter.subscribe'), ['email' => 'Okur@Example.test', 'consent' => '1'])
            ->assertSessionHas('subscribed', 'pending');
        $sub = Subscriber::firstWhere('email', 'okur@example.test');
        $this->assertSame('pending', $sub->status());
        Mail::assertSent(ConfirmSubscription::class, fn ($m) => $m->hasTo('okur@example.test'));

        $this->get(lroute('newsletter.confirm', ['token' => $sub->token]))->assertOk()->assertSee(__('site.confirmed_title'));
        $this->assertSame('active', $sub->fresh()->status());

        // e-postadaki bağlantıyı açmak tek başına aboneliği bitirmez
        $this->get(lroute('newsletter.unsubscribe', ['token' => $sub->token]))->assertOk()->assertSee(__('site.unsubscribe_button'));
        $this->assertSame('active', $sub->fresh()->status());
        $this->post(lroute('newsletter.unsubscribe.confirm', ['token' => $sub->token]))->assertOk();
        $this->assertSame('left', $sub->fresh()->status());

        // tekrar abone olmak yeniden onay ister
        $this->post(lroute('newsletter.subscribe'), ['email' => 'okur@example.test', 'consent' => '1']);
        $this->assertSame('pending', $sub->fresh()->status());
    }

    public function test_without_site_mail_signup_is_active_immediately(): void
    {
        $this->post(lroute('newsletter.subscribe'), ['email' => 'okur@example.test', 'consent' => '1'])
            ->assertSessionHas('subscribed', 'done');
        $this->assertSame('active', Subscriber::first()->status());
        Mail::assertNothingSent();
    }

    public function test_newsletter_goes_only_to_active_subscribers_of_the_chosen_audience(): void
    {
        $this->mailReady();
        $a = $this->sub('a@example.test');
        $b = $this->sub('b@example.test');
        $this->sub('en@example.test', 'active', 'en');
        $this->sub('pending@example.test', 'pending');
        $this->sub('left@example.test', 'left');

        $all = Newsletter::create(['subject' => 'Yeni kitap', 'body' => '<p>Merhaba</p>', 'audience' => 'all']);
        $this->assertSame(3, NewsletterSender::start($all));
        Mail::assertSent(NewsletterMail::class, 3);
        Mail::assertNotSent(NewsletterMail::class, fn ($m) => $m->hasTo('pending@example.test') || $m->hasTo('left@example.test'));
        $all->refresh();
        $this->assertSame(['sent', 3, 3, 0], [$all->status, $all->recipients_count, $all->sent_count, $all->failed_count]);

        // tekrar başlatılamaz (çift gönderim yok)
        $this->assertSame(0, NewsletterSender::start($all));
        Mail::assertSent(NewsletterMail::class, 3);

        $tr = Newsletter::create(['subject' => 'TR', 'body' => '<p>x</p>', 'audience' => 'tr']);
        $this->assertSame(2, NewsletterSender::start($tr));

        $sel = Newsletter::create(['subject' => 'Seçili', 'body' => '<p>x</p>', 'audience' => 'selected', 'subscriber_ids' => [(string) $b->id]]);
        $this->assertSame(1, NewsletterSender::start($sel));
        Mail::assertSent(NewsletterMail::class, fn ($m) => $m->newsletter->is($sel) && $m->hasTo('b@example.test'));

        // her e-postada kişinin kendi ayrılma bağlantısı var
        $html = (new NewsletterMail($all, $a))->render();
        $this->assertStringContainsString(lroute('newsletter.unsubscribe', ['token' => $a->token], 'tr'), $html);
    }

    public function test_failed_deliveries_can_be_retried_without_resending_to_others(): void
    {
        $this->mailReady();
        $this->sub('a@example.test');
        $this->sub('b@example.test');
        $n = Newsletter::create(['subject' => 'Deneme', 'body' => '<p>x</p>', 'audience' => 'all']);
        NewsletterSender::start($n);
        $n->deliveries()->where('email', 'b@example.test')->update(['sent_at' => null, 'error' => 'Gmail günlük sınır']);
        $n->update(['sent_count' => 1, 'failed_count' => 1]);

        $this->assertSame(1, NewsletterSender::retryFailed($n));
        Mail::assertSent(NewsletterMail::class, 3); // 2 ilk gönderim + 1 yeniden deneme
        $n->refresh();
        $this->assertSame([2, 0, 'sent'], [$n->sent_count, $n->failed_count, $n->status]);
    }

    public function test_panel_writes_to_selected_subscribers_and_sends(): void
    {
        $this->mailReady();
        $this->actingAs($this->admin());
        $a = $this->sub('a@example.test');
        $this->sub('b@example.test');
        $pending = $this->sub('p@example.test', 'pending');

        // aboneler listesinden seçilip gelinince seçilenler hazır gelir (onaysız olan alınmaz)
        $this->get(route('filament.admin.resources.bulten-gonderimleri.create', ['aboneler' => $a->id.','.$pending->id]))->assertOk();
        Livewire::withQueryParams(['aboneler' => $a->id.','.$pending->id])->test(CreateNewsletter::class)
            ->assertSet('data.audience', 'selected')
            ->assertSet('data.subscriber_ids', [(string) $a->id])
            ->fillForm(['subject' => 'Size özel', 'body' => '<p>Merhaba</p>'])
            ->call('create')
            ->assertHasNoFormErrors();

        $n = Newsletter::firstWhere('subject', 'Size özel');
        $this->assertTrue($n->isDraft());

        Livewire::test(EditNewsletter::class, ['record' => $n->getRouteKey()])->callAction('send');
        Mail::assertSent(NewsletterMail::class, 1);
        Mail::assertSent(NewsletterMail::class, fn ($m) => $m->hasTo('a@example.test'));
        $this->assertSame('sent', $n->fresh()->status);
    }

    public function test_panel_pages_render_with_data(): void
    {
        $this->actingAs($this->admin());
        $this->sub('a@example.test');
        $this->sub('p@example.test', 'pending');
        $this->sub('l@example.test', 'left');
        $msg = Message::create(['name' => 'Ayşe', 'email' => 'ayse@example.test', 'body' => 'Merhaba', 'locale' => 'tr']);
        $msg->replies()->create(['subject' => 'Yanıt', 'body' => 'Teşekkürler', 'sent_at' => now()]);
        $msg->replies()->create(['subject' => 'Yanıt 2', 'body' => 'Tekrar', 'error' => 'Gmail şifresi yanlış']);
        $draft = Newsletter::create(['subject' => 'Taslak bülten', 'body' => '<p>x</p>']);
        $sent = Newsletter::create(['subject' => 'Giden bülten', 'body' => '<p>y</p>', 'status' => 'sent', 'recipients_count' => 2, 'sent_count' => 1, 'failed_count' => 1, 'sent_at' => now()]);
        $sent->deliveries()->create(['email' => 'x@example.test', 'error' => 'Gmail günlük sınır']);

        $base = 'filament.admin.resources.';
        $this->get(route($base.'mesajlar.index'))->assertOk()->assertSee('Ayşe');
        $this->get(route($base.'aboneler.index'))->assertOk()->assertSee('Onay bekliyor')->assertSee('Tüm abonelere e-posta yaz');
        $this->get(route($base.'bulten-gonderimleri.index'))->assertOk()->assertSee('Taslak bülten')->assertSee('Giden bülten');
        $this->get(route($base.'bulten-gonderimleri.create'))->assertOk()->assertSee('Kime gidecek?');
        $this->get(route($base.'bulten-gonderimleri.edit', $draft))->assertOk()->assertSee('Kendime deneme gönder');
        $this->get(route($base.'bulten-gonderimleri.view', $sent))->assertOk()->assertSee('Gmail günlük sınır')->assertSee('Gönderilemeyenleri yeniden dene');
        // gönderilmiş bülten düzenlenemez
        $this->get(route($base.'bulten-gonderimleri.edit', $sent))->assertRedirect(route($base.'bulten-gonderimleri.view', $sent));

        Livewire::test(ManageMessages::class)->mountTableAction('view', $msg)
            ->assertMountedActionModalSee(['Gönderilen yanıtlar', 'Teşekkürler', 'Gmail şifresi yanlış']);
    }

    public function test_confirming_sends_a_single_welcome_email(): void
    {
        $this->mailReady();
        $sub = $this->sub('okur@example.test', 'pending', 'en');

        $this->get(lroute('newsletter.confirm', ['token' => $sub->token]))->assertOk();
        $this->get(lroute('newsletter.confirm', ['token' => $sub->token]))->assertOk();

        Mail::assertSent(WelcomeSubscriber::class, 1);
        Mail::assertSent(WelcomeSubscriber::class, fn ($m) => $m->hasTo('okur@example.test') && $m->locale === 'en');
    }

    public function test_every_email_shares_the_branded_layout_with_socials_and_contact(): void
    {
        Setting::put('social', ['accounts' => [
            ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/ornek'],
            ['platform' => 'youtube', 'label' => 'YouTube', 'url' => 'https://youtube.com/@ornek'],
        ]]);
        Setting::put('contact', ['phone' => '+90 212 000 00 00', 'email' => 'iletisim@example.test', 'address' => ['tr' => 'Harbiye, İstanbul']]);

        $msg = Message::create(['name' => 'Ayşe', 'email' => 'ayse@example.test', 'body' => 'Merhaba', 'locale' => 'tr']);
        $sub = $this->sub('a@example.test');
        $user = new User(['name' => 'Yelda', 'email' => 'y@example.test']);

        $mails = [
            (new LoginCode('123456', 10))->toMail($user)->render(),
            (new ConfirmSubscription($sub))->render(),
            (new WelcomeSubscriber($sub))->render(),
            (new ContactReceived($msg))->render(),
            (new MessageReplyMail($msg->replies()->create(['subject' => 'Yanıt', 'body' => 'Teşekkürler'])))->render(),
            (new NewsletterMail(Newsletter::create(['subject' => 'Bülten', 'body' => '<p>x</p>']), $sub))->render(),
            (new NewContactMessage($msg))->render(),
        ];

        foreach ($mails as $html) {
            $this->assertStringContainsString('images/mail/social-instagram.png', $html);
            $this->assertStringContainsString('https://youtube.com/@ornek', $html);
            $this->assertStringContainsString('tel:+902120000000', $html);
            $this->assertStringContainsString('mailto:iletisim@example.test', $html);
            $this->assertStringContainsString('Harbiye, İstanbul', $html);
            $this->assertStringContainsString('images/mail/monogram-YC-light.png', $html);
        }
        $this->assertStringContainsString('123456', $mails[0]);
        foreach (['social-instagram', 'social-youtube', 'icon-phone', 'icon-mail', 'icon-pin', 'icon-web', 'monogram-YC-light', 'ornament'] as $img) {
            $this->assertFileExists(public_path("images/mail/{$img}.png"));
        }
    }

    public function test_password_reset_email_is_turkish(): void
    {
        $n = new ResetPassword('tok');
        $n->url = url('/yonetim/password-reset/reset?token=tok');
        $html = $n->toMail(new User(['name' => 'Yelda', 'email' => 'y@example.test']))->render();

        $this->assertStringContainsString('Şifremi sıfırla', $html);
        $this->assertStringNotContainsString('Reset Password', $html);
    }

    public function test_newsletter_html_uses_absolute_urls(): void
    {
        $html = NewsletterMail::emailHtml('<p><img src="/storage/newsletters/a.jpg"> <a href="/kalemimden">oku</a> <a href="https://x.test/y">dış</a></p>');
        $base = rtrim(config('app.url'), '/');
        $this->assertStringContainsString('src="'.$base.'/storage/newsletters/a.jpg"', $html);
        $this->assertStringContainsString('href="'.$base.'/kalemimden"', $html);
        $this->assertStringContainsString('href="https://x.test/y"', $html);
        $this->assertStringContainsString('max-width:100%', $html);
    }
}
