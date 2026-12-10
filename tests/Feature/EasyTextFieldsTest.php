<?php

namespace Tests\Feature;

use App\Filament\Forms\EmphasisInput;
use App\Filament\Forms\WebAddress;
use App\Filament\Pages\FooterSocial;
use App\Filament\Pages\Sections\AboutSection;
use App\Filament\Pages\Sections\ContactSection;
use App\Filament\Pages\Sections\ImprintsSection;
use App\Filament\Pages\Sections\WritingsSection;
use App\Filament\Resources\Imprints\EditImprint;
use App\Filament\Resources\Pages\EditPage;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Quotes\ManageQuotes;
use App\Filament\Resources\TimelineEntries\TimelineEntryResource;
use App\Models\Imprint;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panelde metin yazan kişi hiçbir işaret / kural bilmek zorunda değil:
 * vurgu düğmeyle yapılır, unvanlar etiket olarak girilir, sayı ve ayraçlar kendiliğinden gelir.
 * Veri eskisi gibi saklanır: sitede hiçbir şey değişmez.
 */
class EasyTextFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
        $u = User::create(['name' => 'T', 'email' => 'super@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
    }

    public function test_emphasis_box_shows_no_stars_and_keeps_the_site_format(): void
    {
        // panel: yıldız yok, vurgu italik olarak kutunun içinde; "yıldız" kuralından söz eden yazı yok
        $html = $this->visible($this->get(WritingsSection::getUrl())->assertOk()->getContent());
        $this->assertStringContainsString('Kalem<em>imden</em>', $html);
        $this->assertStringContainsString('Vurgula', $html);
        $this->assertStringNotContainsString('Kalem*imden*', $html);
        $this->assertStringNotContainsString('yıldız', $html);

        // kutudan gelen değer eski biçimde saklanır, sitede aynı vurgu çıkar
        Livewire::test(WritingsSection::class)
            ->set('data._texts.title.tr', 'Kendi *kalemimden*')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Kendi *kalemimden*', Setting::get('pages.writings.title.tr'));
        $this->get('/kalemimden')->assertSee('Kendi <em>kalemimden</em>', false);
    }

    public function test_every_former_star_field_uses_the_emphasis_box(): void
    {
        $screens = [
            WritingsSection::getUrl(),           // bölüm sayfası başlığı + ana sayfa bloğu başlığı + yazarın notu
            FooterSocial::getUrl(),              // alt bilgi kapanış cümlesi
            ContactSection::getUrl(),            // bülten başlığı
            TimelineEntryResource::getUrl('create'), // zaman tüneli alıntısı
            AboutSection::getUrl(), // portre kapanış cümlesi
            PageResource::getUrl('edit', ['record' => Page::homePage()]), // tüm blok başlıkları
        ];
        foreach ($screens as $url) {
            $html = $this->visible($this->get($url)->assertOk()->getContent());
            $this->assertStringContainsString('yc-emph-editor', $html, $url);
            $this->assertStringNotContainsString('yıldız', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/value="[^"]*\*[^"\s]+\*[^"]*"/u', $html, $url);
        }

        // sözler pencerede açılır: alanın türüne bakılır
        $quotes = Livewire::test(ManageQuotes::class)->mountAction('create');
        $instance = $quotes->instance();
        $fields = $instance->getSchema($instance->getMountedActionSchemaName())->getFlatFields(withHidden: true);
        $this->assertInstanceOf(EmphasisInput::class, collect($fields)->first(fn ($f) => str_ends_with($f->getStatePath(), 'text.tr')));
    }

    /** Ekranda görünen HTML (Livewire'ın gizli iç verisi hariç) */
    private function visible(string $html): string
    {
        return (string) preg_replace('/\swire:snapshot="[^"]*"/', '', $html);
    }

    public function test_emphasis_html_matches_the_site_rule(): void
    {
        $this->assertSame('Kitapların doğduğu <em>evler</em>', EmphasisInput::starsToHtml('Kitapların doğduğu *evler*'));
        $this->assertSame('a &lt;b&gt;<br><em>c</em>', EmphasisInput::starsToHtml("a <b>\n*c*"));
        $this->assertSame((string) emphasis('Bas*ında*'), EmphasisInput::starsToHtml('Bas*ında*'));
    }

    public function test_imprint_count_is_shown_as_a_number_and_stays_automatic(): void
    {
        $count = Imprint::active()->count();
        $lede = Livewire::test(ImprintsSection::class)->get('data._texts.lede.tr');
        $this->assertStringNotContainsString(':count', $lede);
        $this->assertStringContainsString("kuran {$count} yayınevi", $lede);

        // değiştirilmeden kaydedilirse hazır metin kalır: yayınevi eklenince sayı sitede kendiliğinden artar
        Livewire::test(ImprintsSection::class)->call('save')->assertHasNoErrors();
        $this->assertNull(Setting::get('pages.imprints.lede.tr'));
        Imprint::create(['name' => 'Yeni Yayınevi', 'slug' => 'yeni-yayinevi', 'is_active' => true]);
        $this->get('/yayinevleri')->assertSee('kuran '.($count + 1).' yayınevi', false);
    }

    public function test_roles_and_imprint_fields_are_entered_as_tags(): void
    {
        // ana sayfa › karşılama: unvanlar etiket olarak gelir, eski biçimde (virgüllü) saklanır
        $home = Page::homePage();
        $edit = Livewire::test(EditPage::class, ['record' => $home->getRouteKey()]);
        $blocks = $edit->get('data.blocks');
        $heroKey = collect($blocks)->search(fn ($b) => ($b['type'] ?? null) === 'hero');
        $this->assertSame(['Yayıncı', 'Yazar', 'Destek Medya Grubu Kurucusu'], $blocks[$heroKey]['data']['roles']['tr']);
        $edit->set("data.blocks.{$heroKey}.data.roles.tr", ['Yazar', 'Yayıncı'])->call('save')->assertHasNoErrors();
        $hero = collect($home->fresh()->blocks)->firstWhere('type', 'hero');
        $this->assertSame('Yazar, Yayıncı', $hero['data']['roles']['tr']);

        // yayınevinin alanları: "·" ile saklanır, sitede ayrı etiketler
        $imprint = Imprint::query()->firstOrFail();
        $imprint->update(['tagline' => ['tr' => 'Edebiyat · Araştırma']]);
        $page = Livewire::test(EditImprint::class, ['record' => $imprint->getRouteKey()]);
        $this->assertSame(['Edebiyat', 'Araştırma'], $page->get('data.tagline.tr'));
        $page->set('data.tagline.tr', ['Edebiyat', 'Anı, Deneme'])->call('save')->assertHasNoErrors();
        $this->assertSame('Edebiyat · Anı Deneme', $imprint->fresh()->t('tagline'));
    }

    public function test_web_addresses_do_not_need_https(): void
    {
        $this->assertSame('https://instagram.com/yelda', WebAddress::normalize('instagram.com/yelda'));
        $this->assertSame('https://www.ornek.com', WebAddress::normalize(' www.ornek.com '));
        $this->assertSame('http://eski.com', WebAddress::normalize('http://eski.com'));
        $this->assertSame('/kitaplar', WebAddress::normalize('/kitaplar'));
        $this->assertNull(WebAddress::normalize('  '));

        Livewire::test(FooterSocial::class)
            ->set('data.social.accounts', [['platform' => 'instagram', 'url' => 'instagram.com/yelda']])
            ->call('save')->assertHasNoErrors();
        $this->assertSame('https://instagram.com/yelda', Setting::get('social.accounts')[0]['url'] ?? null);
    }

    public function test_contact_topics_need_no_code(): void
    {
        $page = Livewire::test(ContactSection::class);
        $topics = $page->get('data.contact.topics') ?? [];
        $topics['yeni'] = ['label' => ['tr' => 'Basın ve röportaj', 'en' => 'Press'], 'email' => null];
        $page->set('data.contact.topics', $topics)->call('save')->assertHasNoErrors();

        $saved = collect(Setting::get('contact.topics'));
        $this->assertSame('basin_ve_roportaj', $saved->last()['key']);
        // eski konuların iç adı değişmez
        $this->assertSame(collect($topics)->pluck('key')->filter()->values()->all(), $saved->pluck('key')->slice(0, -1)->values()->all());
    }

    public function test_author_note_shows_apostrophes_correctly(): void
    {
        $home = Page::homePage();
        $blocks = collect($home->blocks)->map(function ($b) {
            if ($b['type'] === 'writings') {
                $b['data']['note'] = ['tr' => "Okur'a *yakın* & içten"];
                $b['data']['limit'] = 0;
            }

            return $b;
        })->all();
        $home->update(['blocks' => $blocks]);
        \App\Models\Post::query()->delete();

        $this->get('/')->assertOk()->assertSee('Okur&#039;a <em>yakın</em> &amp; içten', false)->assertDontSee('&amp;#039;', false);
    }

    public function test_seal_gets_its_separator_automatically(): void
    {
        Setting::put('footer', ['seal' => ['tr' => 'YELDA KİTAPLIĞI · İSTANBUL']]);
        $this->get('/')->assertOk()->assertSee('YELDA KİTAPLIĞI · İSTANBUL · ', false);
    }
}
