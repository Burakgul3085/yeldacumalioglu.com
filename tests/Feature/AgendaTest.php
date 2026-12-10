<?php

namespace Tests\Feature;

use App\Filament\Pages\Agenda;
use App\Mail\AgendaDigestMail;
use App\Mail\AgendaReminderMail;
use App\Models\AgendaEntry;
use App\Models\User;
use App\Support\Agenda\Calendar;
use App\Support\Agenda\Occurrence;
use Carbon\CarbonImmutable;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** Ajanda: kişiye özel kayıtlar, tekrarlar, e-posta hatırlatıcıları ve sabah özeti. */
class AgendaTest extends TestCase
{
    use RefreshDatabase;

    protected User $me;

    protected User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
        $this->me = User::create(['name' => 'Yelda Cumalıoğlu', 'email' => 'me@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $this->me->assignRole('super-admin');
        $this->other = User::create(['name' => 'Editör', 'email' => 'ed@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $this->other->assignRole('editor');
        $this->actingAs($this->me);
    }

    protected function entry(array $attrs = [], ?User $user = null): AgendaEntry
    {
        $e = new AgendaEntry(array_merge(['title' => 'Fuar toplantısı', 'starts_on' => '2026-12-14', 'color' => 'wine', 'repeat' => 'none'], $attrs));
        $e->user()->associate($user ?? $this->me);
        $e->save();

        return $e;
    }

    protected function days(AgendaEntry $e, string $from, string $to): array
    {
        return array_map(fn ($d) => $d->toDateString(), Calendar::dates($e, CarbonImmutable::parse($from), CarbonImmutable::parse($to)));
    }

    public function test_agenda_is_in_the_menu_and_every_view_renders(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00'));
        $this->entry(['title' => 'Kapak provası', 'start_time' => '14:30', 'end_time' => '15:30', 'notes' => '<p>Altın <strong>varak</strong></p>']);
        $this->entry(['title' => 'Editörün özel notu'], $this->other);

        $this->get('/yonetim')->assertOk()->assertSee('Ajanda')->assertSee('Bugün ajandada')->assertSee('Kapak provası')->assertDontSee('Editörün özel notu');

        foreach (['month', 'week', 'day'] as $mode) {
            $this->get(Agenda::getUrl(['gorunum' => $mode, 'gun' => '2026-12-14']))->assertOk()
                ->assertSee('Kapak provası')->assertDontSee('Editörün özel notu')
                ->assertSee('Yalnızca size görünür');
        }
        $this->get(Agenda::getUrl(['gorunum' => 'day', 'gun' => '2026-12-14']))->assertSee('Altın <strong>varak</strong>', false)->assertSee('14.30');

        // editör kendi ajandasını görür, başkasınınkini görmez
        $this->flushSession();
        $this->actingAs($this->other)->get(Agenda::getUrl(['gun' => '2026-12-14']))->assertOk()
            ->assertSee('Editörün özel notu')->assertDontSee('Kapak provası');
    }

    public function test_entries_are_created_edited_and_deleted_from_the_window(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00'));

        Livewire::test(Agenda::class)
            ->callAction(TestAction::make('createEntry')->arguments(['date' => '2026-12-18', 'hour' => 9]), [
                'title' => 'Yayınevi toplantısı',
                'notes' => '<p onclick="x()">Gündem: <strong>bahar</strong> kitapları<script>alert(1)</script></p>',
                'color' => 'gold',
                'reminders' => ['15m', '1d'],
            ])->assertHasNoActionErrors();

        $e = AgendaEntry::sole();
        $this->assertSame($this->me->id, $e->user_id);
        $this->assertSame('2026-12-18', $e->starts_on->toDateString());
        $this->assertSame('09:00', $e->startTime());
        $this->assertSame('10:00', $e->endTime());
        $this->assertSame(['15m', '1d'], $e->reminders);
        $this->assertSame('<p>Gündem: <strong>bahar</strong> kitapları</p>', $e->notes);

        // tüm güne çevrilince saatli hatırlatıcılar düşer
        Livewire::test(Agenda::class)
            ->callAction(TestAction::make('editEntry')->arguments(['id' => $e->id]), ['start_time' => null, 'reminders' => ['morning']])
            ->assertHasNoActionErrors();
        $e->refresh();
        $this->assertNull($e->start_time);
        $this->assertNull($e->end_time);
        $this->assertSame(['morning'], $e->reminders);

        // bitiş başlangıçtan önce olamaz
        Livewire::test(Agenda::class)
            ->callAction(TestAction::make('editEntry')->arguments(['id' => $e->id]), ['start_time' => '15:00', 'end_time' => '14:00'])
            ->assertHasActionErrors(['end_time']);

        Livewire::test(Agenda::class)
            ->callAction([TestAction::make('editEntry')->arguments(['id' => $e->id]), TestAction::make('deleteEntry')]);
        $this->assertDatabaseCount('agenda_entries', 0);
    }

    public function test_someone_elses_entry_cannot_be_touched(): void
    {
        $foreign = $this->entry(['title' => 'Başkasının'], $this->other);

        Livewire::test(Agenda::class)
            ->call('toggleDone', $foreign->id, '2026-12-14')
            ->call('moveEntry', $foreign->id, '2026-12-20')
            ->callAction(TestAction::make('editEntry')->arguments(['id' => $foreign->id]), ['title' => 'Değişti']);

        $foreign->refresh();
        $this->assertSame('Başkasının', $foreign->title);
        $this->assertNull($foreign->done_dates);
        $this->assertSame('2026-12-14', $foreign->starts_on->toDateString());
    }

    public function test_repeats_open_on_the_right_days(): void
    {
        $weekly = $this->entry(['repeat' => 'weekly', 'starts_on' => '2026-12-02', 'repeat_until' => '2026-12-23']);
        $this->assertSame(['2026-12-09', '2026-12-16', '2026-12-23'], $this->days($weekly, '2026-12-05', '2026-12-31'));

        $monthly = $this->entry(['repeat' => 'monthly', 'starts_on' => '2026-01-31']);
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'], $this->days($monthly, '2026-01-01', '2026-04-30'));

        $birthday = $this->entry(['repeat' => 'yearly', 'starts_on' => '2024-02-29']);
        $this->assertSame(['2025-02-28', '2026-02-28', '2027-02-28', '2028-02-29'], $this->days($birthday, '2025-01-01', '2028-12-31'));

        $daily = $this->entry(['repeat' => 'daily', 'starts_on' => '2026-12-30']);
        $this->assertSame(['2026-12-30', '2026-12-31', '2027-01-01'], $this->days($daily, '2026-12-01', '2027-01-01'));

        $once = $this->entry(['starts_on' => '2026-12-14']);
        $this->assertSame([], $this->days($once, '2026-12-15', '2026-12-31'));

        // tamamlama her günde ayrı tutulur
        Livewire::test(Agenda::class)->call('toggleDone', $weekly->id, '2026-12-16');
        $this->assertTrue($weekly->fresh()->isDoneOn('2026-12-16'));
        $this->assertFalse($weekly->fresh()->isDoneOn('2026-12-23'));
    }

    public function test_drag_and_drop_moves_one_off_entries_and_keeps_their_length(): void
    {
        $e = $this->entry(['start_time' => '14:30', 'end_time' => '16:00']);
        $r = $this->entry(['repeat' => 'weekly', 'start_time' => '09:00']);

        Livewire::test(Agenda::class)
            ->call('moveEntry', $e->id, '2026-12-17', 10)
            ->call('moveEntry', $r->id, '2026-12-20', 11);

        $e->refresh();
        $this->assertSame(['2026-12-17', '10:30', '12:00'], [$e->starts_on->toDateString(), $e->startTime(), $e->endTime()]);
        $this->assertSame(['2026-12-14', '09:00'], [$r->fresh()->starts_on->toDateString(), $r->fresh()->startTime()]);
    }

    public function test_reminders_go_once_at_the_right_time(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00'));
        $e = $this->entry(['title' => 'Basın toplantısı', 'start_time' => '14:00', 'reminders' => ['15m', '1d']]);
        $this->entry(['title' => 'Editörün', 'start_time' => '14:00', 'reminders' => ['15m']], $this->other);

        $this->travelTo(CarbonImmutable::parse('2026-12-13 13:59'));
        $this->artisan('agenda:send');
        Mail::assertNothingSent();

        $this->travelTo(CarbonImmutable::parse('2026-12-13 14:00:20'));    // 1 gün önce
        $this->artisan('agenda:send');
        $this->artisan('agenda:send');                                    // aynı dakika ikinci kez: gitmez
        Mail::assertSent(AgendaReminderMail::class, fn ($m) => $m->hasTo('me@example.test') && $m->reminder === '1d');
        Mail::assertSent(AgendaReminderMail::class, 1);

        $this->travelTo(CarbonImmutable::parse('2026-12-14 13:45'));      // 15 dk önce
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaReminderMail::class, 3);                   // + editörün kendi hatırlatıcısı
        Mail::assertSent(AgendaReminderMail::class, fn ($m) => $m->hasTo('ed@example.test') && $m->occurrence->entry->title === 'Editörün');

        $this->travelTo(CarbonImmutable::parse('2026-12-14 15:00'));
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaReminderMail::class, 3);
        $this->assertDatabaseCount('agenda_reminders_sent', 3);
    }

    public function test_missed_reminders_catch_up_but_done_or_stale_ones_do_not(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-01 09:00'));
        $this->entry(['title' => 'Kaçan', 'start_time' => '12:00', 'reminders' => ['at']]);
        $this->entry(['title' => 'Eski', 'start_time' => '03:00', 'reminders' => ['at']]);
        $done = $this->entry(['title' => 'Bitti', 'start_time' => '12:00', 'reminders' => ['at']]);
        $done->forceFill(['done_dates' => ['2026-12-14']])->save();

        // sunucu 12.00'de kapalıydı, 13.30'da açıldı: 12.00 hatırlatıcısı gecikmeli gider, 03.00 (6 saatten eski) gitmez
        $this->travelTo(CarbonImmutable::parse('2026-12-14 13:30'));
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaReminderMail::class, 1);
        Mail::assertSent(AgendaReminderMail::class, fn ($m) => $m->occurrence->entry->title === 'Kaçan');

        // zamanı geçmiş bir hatırlatıcıyla yeni kurulan kayıt geriye dönük e-posta göndermez
        $this->entry(['title' => 'Sonradan', 'start_time' => '14:00', 'reminders' => ['1h']]);
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaReminderMail::class, 1);
    }

    public function test_all_day_and_repeating_reminders(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-01-01 10:00'));
        $this->entry(['title' => 'Annemin doğum günü', 'starts_on' => '2020-12-15', 'repeat' => 'yearly', 'reminders' => ['1d', 'morning']]);

        $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00'));
        $this->artisan('agenda:send');
        $this->travelTo(CarbonImmutable::parse('2026-12-15 09:00'));
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaReminderMail::class, 2);
        Mail::assertSent(AgendaReminderMail::class, fn ($m) => $m->occurrence->date->toDateString() === '2026-12-15' && $m->reminder === 'morning');
    }

    public function test_morning_digest_goes_once_and_only_on_busy_days(): void
    {
        Mail::fake();
        $this->travelTo(CarbonImmutable::parse('2026-12-01 09:00'));
        $this->entry(['title' => 'Matbaa', 'starts_on' => '2026-12-14', 'start_time' => '11:00']);
        $this->entry(['title' => 'Yarınki iş', 'starts_on' => '2026-12-15']);
        $this->entry(['title' => 'Editörün işi', 'starts_on' => '2026-12-14'], $this->other);
        $this->other->forceFill(['agenda_digest' => false])->save();

        $this->travelTo(CarbonImmutable::parse('2026-12-14 07:59'));
        $this->artisan('agenda:send');
        Mail::assertNotSent(AgendaDigestMail::class);

        $this->travelTo(CarbonImmutable::parse('2026-12-14 08:00'));
        $this->artisan('agenda:send');
        $this->travelTo(CarbonImmutable::parse('2026-12-14 08:01'));
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaDigestMail::class, 1);
        Mail::assertSent(AgendaDigestMail::class, fn ($m) => $m->hasTo('me@example.test')
            && $m->today->pluck('entry.title')->all() === ['Matbaa']
            && $m->upcoming->pluck('entry.title')->all() === ['Yarınki iş']);

        // boş gün: e-posta yok
        $this->travelTo(CarbonImmutable::parse('2026-12-16 08:05'));
        $this->artisan('agenda:send');
        Mail::assertSent(AgendaDigestMail::class, 1);

        // kapatılınca gitmez
        Livewire::test(Agenda::class)->call('toggleDigest');
        $this->assertFalse($this->me->fresh()->agenda_digest);
    }

    public function test_emails_render_in_the_site_design(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00'));
        $e = $this->entry(['title' => 'Kapak provası', 'start_time' => '14:30', 'end_time' => '15:30', 'notes' => '<p>Altın <strong>varak</strong> & sırt</p>', 'repeat' => 'weekly']);
        $o = new Occurrence($e, CarbonImmutable::parse('2026-12-14'));

        $html = (new AgendaReminderMail($o, '1h'))->render();
        $this->assertStringContainsString('Kapak provası', $html);
        $this->assertStringContainsString('1 saat sonra başlıyor.', $html);
        $this->assertStringContainsString('14.30 – 15.30', $html);
        $this->assertStringContainsString('Her hafta', $html);
        $this->assertMatchesRegularExpression('/Altın <strong[^>]*>varak<\/strong> &amp; sırt/u', $html);
        $this->assertStringContainsString('Ajandada aç', $html);
        $this->assertStringContainsString('/yonetim/ajanda?gun=2026-12-14', $html);
        $this->assertSame('Hatırlatma: Kapak provası — Bugün 14.30', (new AgendaReminderMail($o, '1h'))->envelope()->subject);

        $digest = new AgendaDigestMail($this->me, CarbonImmutable::parse('2026-12-14'), collect([$o]), collect([new Occurrence($e, CarbonImmutable::parse('2026-12-21'))]));
        $html = $digest->render();
        $this->assertMatchesRegularExpression('/Günaydın, <em[^>]*>Yelda<\/em>/u', $html);
        $this->assertStringContainsString('Önümüzdeki günler', $html);
        $this->assertStringContainsString('21 Aralık Pazartesi', $html);
        $this->assertSame('Bugün ajandanızda 1 kayıt var — 14 Aralık Pazartesi', $digest->envelope()->subject);
    }

    public function test_search_finds_titles_and_notes(): void
    {
        $this->entry(['title' => 'Kapak provası']);
        $this->entry(['title' => 'Toplantı', 'notes' => '<p>matbaa ile kapak kâğıdı</p>']);
        $this->entry(['title' => 'Alakasız']);
        $this->entry(['title' => 'Kapak (başkası)'], $this->other);

        $c = Livewire::test(Agenda::class)->set('search', 'kapak');
        $this->assertEqualsCanonicalizing(['Kapak provası', 'Toplantı'], $c->instance()->searchResults()->pluck('title')->all());
        $c->assertSee('2 kayıt');
    }
}
