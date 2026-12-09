<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmSubscription;
use App\Mail\ContactReceived;
use App\Mail\NewContactMessage;
use App\Mail\WelcomeSubscriber;
use App\Models\Message;
use App\Models\Subscriber;
use App\Support\MailSettings;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

use function Illuminate\Support\defer;

class ContactController extends Controller
{
    public function __construct(protected Seo $seo) {}

    public function show()
    {
        $this->seo->set(__('site.contact'), tr(setting('contact.intro')));

        $topics = collect(setting('contact.topics', []));
        // ?konu=basin gibi bir bağlantıyla gelindiyse o konu seçili açılır
        $preset = $topics->firstWhere('key', request()->query('konu'))['key'] ?? null;

        return view('pages.contact', ['topics' => $topics, 'presetTopic' => $preset]);
    }

    public function send(Request $request)
    {
        // Bot tuzağı: görünmez alan doluysa sessizce kabul et
        if (filled($request->input('website'))) {
            return back()->with('sent', true);
        }

        $data = $request->validate([
            'topic' => ['nullable', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ], [], [
            'name' => __('site.form.name'), 'email' => __('site.form.email'), 'body' => __('site.form.message'), 'consent' => __('site.form.consent_short'),
        ]);

        $topic = collect(setting('contact.topics', []))->firstWhere('key', $data['topic'] ?? null);

        $message = Message::create([
            'topic' => $topic ? tr($topic['label'], 'tr') : null,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'organization' => $data['organization'] ?? null,
            'body' => $data['body'],
            'locale' => app()->getLocale(),
            'ip' => $request->ip(),
            'consent_at' => now(),
        ]);

        $to = ($topic['email'] ?? null) ?: setting('contact.notify_email') ?: MailSettings::address();
        // e-postalar yanıt gönderildikten sonra yollanır: posta sunucusu yavaşsa ziyaretçi beklemez
        defer(function () use ($to, $message) {
            if ($to) {
                rescue(fn () => Mail::to($to)->send(new NewContactMessage($message)), report: true);
            }
            // gönderene "mesajınız ulaştı" (aynı adrese saatte en çok bir kez: form, başkasına e-posta yağdırmak için kullanılamaz)
            if (MailSettings::isConfigured() && RateLimiter::attempt('contact-ack:'.mb_strtolower($message->email), 1, fn () => true, 3600)) {
                rescue(fn () => Mail::to($message->email, $message->name)->send(new ContactReceived($message)), report: true);
            }
        });

        return redirect()->to(lroute('contact').'#form')->with('sent', true);
    }

    public function subscribe(Request $request)
    {
        if (filled($request->input('website'))) {
            return back()->with('subscribed', 'pending');
        }

        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email:rfc', 'max:160'],
            'consent' => ['accepted'],
        ]);

        $sub = Subscriber::firstOrNew(['email' => mb_strtolower($data['email'])]);

        // zaten aktif abone: bir şey değişmez (başkası adını yazarak dilini değiştiremesin)
        if ($sub->exists && $sub->status() === 'active') {
            return back()->with('subscribed', 'done')->withFragment('bulten');
        }

        $sub->fill(['locale' => app()->getLocale(), 'consent_at' => now(), 'unsubscribed_at' => null, 'confirmed_at' => null]);

        // site e-postası ayarlı değilse onay e-postası gönderilemez: abonelik doğrudan başlar
        if (! MailSettings::isConfigured()) {
            $sub->confirmed_at = now();
            $sub->save();

            return back()->with('subscribed', 'done')->withFragment('bulten');
        }

        // çift onay: e-postadaki bağlantıya tıklanınca aktif olur (aynı adrese 10 dakikada bir onay e-postası)
        $send = ! $sub->confirmation_sent_at || $sub->confirmation_sent_at->lt(now()->subMinutes(10));
        if ($send) {
            $sub->confirmation_sent_at = now();
        }
        $sub->save();
        if ($send) {
            defer(fn () => rescue(fn () => Mail::to($sub->email)->send(new ConfirmSubscription($sub)), report: true));
        }

        return back()->with('subscribed', 'pending')->withFragment('bulten');
    }

    public function confirm(string $token)
    {
        $this->seo->noindex = true;
        $sub = Subscriber::where('token', $token)->first();

        if (! $sub || $sub->unsubscribed_at) {
            return view('pages.message', ['title' => __('site.confirm_invalid_title'), 'text' => __('site.confirm_invalid_text')]);
        }
        // ilk onayda "hoş geldiniz" e-postası (bağlantı tekrar açılırsa yeniden gitmez)
        if (! $sub->confirmed_at) {
            $sub->confirmed_at = now();
            $sub->save();
            if (MailSettings::isConfigured()) {
                defer(fn () => rescue(fn () => Mail::to($sub->email)->send(new WelcomeSubscriber($sub)), report: true));
            }
        }

        return view('pages.message', ['title' => __('site.confirmed_title'), 'text' => __('site.confirmed_text')]);
    }

    /** E-postadaki bağlantı yalnızca onay sayfasını açar (e-posta tarayıcıları bağlantıyı açınca abonelik düşmesin) */
    public function unsubscribe(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        $this->seo->noindex = true;

        if ($sub->unsubscribed_at) {
            return view('pages.message', ['title' => __('site.unsubscribed_title'), 'text' => __('site.unsubscribed_text')]);
        }

        return view('pages.unsubscribe', ['sub' => $sub]);
    }

    public function unsubscribeConfirm(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        $sub->unsubscribed_at ??= now();
        $sub->save();
        $this->seo->noindex = true;

        return view('pages.message', ['title' => __('site.unsubscribed_title'), 'text' => __('site.unsubscribed_text')]);
    }
}
