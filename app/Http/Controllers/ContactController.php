<?php

namespace App\Http\Controllers;

use App\Mail\NewContactMessage;
use App\Models\Message;
use App\Models\Subscriber;
use App\Support\MailSettings;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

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
        if ($to) {
            // e-posta yanıt gönderildikten sonra yollanır: posta sunucusu yavaşsa ziyaretçi beklemez
            \Illuminate\Support\defer(fn () => rescue(fn () => Mail::to($to)->send(new NewContactMessage($message)), report: true));
        }

        return redirect()->to(lroute('contact').'#form')->with('sent', true);
    }

    public function subscribe(Request $request)
    {
        if (filled($request->input('website'))) {
            return back()->with('subscribed', true);
        }

        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email:rfc', 'max:160'],
            'consent' => ['accepted'],
        ]);

        $sub = Subscriber::firstOrNew(['email' => mb_strtolower($data['email'])]);
        $sub->fill(['locale' => app()->getLocale(), 'consent_at' => now(), 'unsubscribed_at' => null])->save();

        return back()->with('subscribed', true)->withFragment('bulten');
    }

    public function unsubscribe(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        $sub->update(['unsubscribed_at' => now()]);
        $this->seo->noindex = true;

        return view('pages.message', ['title' => __('site.unsubscribed_title'), 'text' => __('site.unsubscribed_text')]);
    }
}
