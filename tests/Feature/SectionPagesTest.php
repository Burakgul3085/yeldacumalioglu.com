<?php

namespace Tests\Feature;

use App\Filament\Pages\Appearance;
use App\Filament\Pages\FooterSocial;
use App\Filament\Pages\LegalTexts;
use App\Filament\Pages\Sections\AboutSection;
use App\Filament\Pages\Sections\ArchiveSection;
use App\Filament\Pages\Sections\ContactSection;
use App\Filament\Pages\Sections\EventsSection;
use App\Filament\Pages\Sections\ImprintsSection;
use App\Filament\Pages\Sections\PressSection;
use App\Filament\Pages\Sections\WritingsSection;
use App\Filament\Pages\SeoSettings;
use App\Filament\Pages\SiteIdentity;
use App\Filament\Resources\Books\EditBook;
use App\Filament\Resources\MenuItems\ManageMenuItems;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\Pages\CreatePage;
use App\Filament\Resources\Pages\EditPage;
use App\Filament\Resources\Pages\ListPages;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Tags\TagResource;
use App\Models\Book;
use App\Models\Imprint;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panel düzeni: her site bölümünün her şeyi kendi "… sayfası" ekranında.
 * Veriler yerinde kalır (ayarlar, menü kaydı, ana sayfa bloğu); ekranlar yalnızca kendi alanlarını yazar.
 */
class SectionPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
    }

    protected function login(string $role = 'super-admin'): User
    {
        $u = User::create(['name' => 'T', 'email' => "{$role}@example.test", 'password' => 'secret-pass', 'is_active' => true]);
        $u->assignRole($role);
        $this->actingAs($u);

        return $u;
    }

    public function test_every_new_screen_opens_and_saves_without_errors(): void
    {
        $this->login();
        foreach ([AboutSection::class, ImprintsSection::class, WritingsSection::class, ArchiveSection::class, PressSection::class,
            EventsSection::class, ContactSection::class, SiteIdentity::class, FooterSocial::class, LegalTexts::class,
            Appearance::class, SeoSettings::class] as $page) {
            $this->get($page::getUrl())->assertOk();
        }
        foreach ([AboutSection::class, ImprintsSection::class, WritingsSection::class, ArchiveSection::class, PressSection::class,
            EventsSection::class, ContactSection::class, SiteIdentity::class, FooterSocial::class, LegalTexts::class,
            Appearance::class, SeoSettings::class] as $page) {
            Livewire::test($page)->assertOk()->call('save')->assertHasNoErrors();
        }
    }

    public function test_editors_can_use_section_screens(): void
    {
        $this->login('editor');
        $this->get(WritingsSection::getUrl())->assertOk();
        $this->get(ContactSection::getUrl())->assertOk();
    }

    public function test_sidebar_follows_the_site_sections(): void
    {
        $this->login();
        $this->get(WritingsSection::getUrl())->assertOk()
            ->assertSeeInOrder(['Portre sayfası', 'Zaman tüneli', 'Sözler', 'Yayınevleri sayfası', 'Kitaplar',
                'Kalemimden sayfası', 'Yazılar', 'Kendi kitapları', 'Arşiv sayfası', 'Albümler', 'Basında sayfası', 'Etkinlikler sayfası',
                'İletişim sayfası', 'Gelen mesajlar', 'Site kimliği', 'Alt bilgi ve sosyal medya', 'Menü sırası', 'Ek sayfalar', 'Yasal metinler'])
            ->assertDontSee('Yazar ve çevirmenler')
            ->assertDontSee('Portre metinleri')
            ->assertDontSee('Site ayarları');
    }

    public function test_page_title_and_lede_come_from_the_panel_with_language_fallback(): void
    {
        $this->login();
        // bugünkü metin hazır gelir
        Livewire::test(WritingsSection::class)
            ->assertSet('data._texts.title.tr', 'Kalem*imden*')
            ->set('data._texts.title.tr', 'Kendi *sayfalarım*')
            ->set('data._texts.lede.tr', 'Yeni giriş cümlesi.')
            ->call('save')->assertHasNoErrors();

        $this->get('/kalemimden')->assertOk()->assertSee('Kendi <em>sayfalarım</em>', false)->assertSee('Yeni giriş cümlesi.');
        // İngilizce değiştirilmedi: İngilizce sayfaya Türkçe metin düşmez
        $this->get('/en/writings')->assertOk()->assertDontSee('Yeni giriş cümlesi.')->assertSee(__('site.writings_page.lede', [], 'en'));
        // hazır metinle aynı olan saklanmaz
        $this->assertNull(setting('pages.writings.title.en'));

        // boşaltılınca hazır metne döner
        Livewire::test(WritingsSection::class)->set('data._texts.lede.tr', '')->call('save');
        $this->get('/kalemimden')->assertSee(__('site.writings_page.lede', [], 'tr'));
    }

    public function test_imprints_lede_keeps_the_house_count(): void
    {
        $this->login();
        Livewire::test(ImprintsSection::class)->set('data._texts.lede.tr', ':count yayınevi, tek aile.')->call('save');
        $this->get('/yayinevleri')->assertOk()->assertDontSee(':count yayınevi')->assertSee('yayınevi, tek aile.');
    }

    public function test_menu_label_and_home_section_are_edited_in_place(): void
    {
        $this->login();
        $home = Page::homePage();
        $before = collect($home->blocks);
        $menu = MenuItem::where('route_name', 'writings.index')->firstOrFail();

        Livewire::test(WritingsSection::class)
            ->assertSet("data._menu.{$menu->id}.label.tr", 'Kalemimden')
            ->assertSet('data._home.writings.heading.tr', '*Kalemimden*')
            ->set("data._menu.{$menu->id}.label.tr", 'Yazılarım')
            ->set('data._home.writings.heading.tr', 'Kalemimden *seçmeler*')
            ->set('data._home.writings.posts', 5)
            ->call('save')->assertHasNoErrors();

        $this->assertSame('Yazılarım', $menu->fresh()->t('label', 'tr'));
        $this->assertSame('Writings', $menu->fresh()->t('label', 'en'));

        $after = collect($home->fresh()->blocks);
        $this->assertSame($before->count(), $after->count());
        $writings = $after->firstWhere('type', 'writings')['data'];
        $this->assertSame('Kalemimden *seçmeler*', $writings['heading']['tr']);
        $this->assertEquals(5, $writings['posts']);
        $this->assertSame($before->firstWhere('type', 'writings')['data']['note'], $writings['note']);
        // diğer bloklar olduğu gibi
        $this->assertEquals($before->where('type', '!=', 'writings')->values()->all(), $after->where('type', '!=', 'writings')->values()->all());

        $this->get('/')->assertOk()->assertSee('Kalemimden <em>seçmeler</em>', false)->assertSee('Yazılarım');
    }

    public function test_screens_sharing_a_settings_group_do_not_erase_each_other(): void
    {
        $this->login();
        Storage::fake('public');
        foreach (['site/ana.jpg', 'site/imza.png', 'site/portre.jpg', 'presskit/bio.pdf'] as $file) {
            Storage::disk('public')->put($file, 'x');
        }
        Setting::put('media', ['portrait' => 'site/ana.jpg', 'signature' => 'site/imza.png', 'portrait_alt' => 'site/portre.jpg', 'presskit' => [['title' => ['tr' => 'Biyografi'], 'file' => 'presskit/bio.pdf']]]);
        Setting::put('legal', ['privacy' => ['tr' => '<p>KVKK</p>'], 'form_consent' => ['tr' => 'Onaylıyorum']]);
        Setting::put('footer', ['motto' => ['tr' => 'Açık defter'], 'show_imprints' => false, 'imprints_label' => ['tr' => 'Yayınevlerimiz']]);

        Livewire::test(SiteIdentity::class)->call('save')->assertHasNoErrors();
        Livewire::test(AboutSection::class)->call('save')->assertHasNoErrors();
        Livewire::test(ContactSection::class)->set('data.legal.form_consent.tr', 'Kabul ediyorum')->call('save');
        Livewire::test(LegalTexts::class)->call('save');
        Livewire::test(FooterSocial::class)->set('data.footer.motto.tr', 'Yeni defter')->call('save');
        Livewire::test(ImprintsSection::class)->call('save');

        $this->assertSame('site/ana.jpg', setting('media.portrait'));
        $this->assertSame('site/imza.png', setting('media.signature'));
        $this->assertSame('site/portre.jpg', setting('media.portrait_alt'));
        $this->assertSame('presskit/bio.pdf', setting('media.presskit.0.file'));
        $this->assertSame('<p>KVKK</p>', setting('legal.privacy.tr'));
        $this->assertSame('Kabul ediyorum', setting('legal.form_consent.tr'));
        $this->assertSame('Yeni defter', setting('footer.motto.tr'));
        $this->assertFalse(setting('footer.show_imprints'));
        $this->assertSame('Yayınevlerimiz', setting('footer.imprints_label.tr'));
    }

    public function test_people_are_managed_inside_the_book_form(): void
    {
        $this->login();
        $imprint = Imprint::query()->firstOrFail();
        $book = Book::create(['imprint_id' => $imprint->id, 'title' => 'Deneme kitabı', 'slug' => 'deneme-kitabi']);
        $person = Person::create(['name' => 'Ahmet Yanlış']);
        $book->contributors()->create(['person_id' => $person->id, 'role' => 'author', 'sort' => 0]);

        $page = Livewire::test(EditBook::class, ['record' => $book->getRouteKey()]);
        $key = array_key_first($page->get('data.contributors'));
        $page->callAction(TestAction::make('editOption')->schemaComponent("contributors.{$key}.person_id"), ['name' => 'Ahmet Doğru'])
            ->assertHasNoActionErrors();

        $this->assertSame('Ahmet Doğru', $person->fresh()->name);
        // ayrı kişi listesi menüde yok
        $this->get(WritingsSection::getUrl())->assertDontSee(PersonResource::getUrl(), false);
    }

    public function test_book_story_is_edited_in_the_panel_and_shown_on_the_book_page(): void
    {
        $this->login();
        $book = Book::create(['title' => 'Hikâyeli kitap', 'slug' => 'hikayeli-kitap', 'is_own' => true, 'is_published' => true]);

        Livewire::test(EditBook::class, ['record' => $book->getRouteKey()])
            ->fillForm(['story' => ['tr' => '<h3>Nasıl doğdu</h3><p>Bir fotoğraftan doğdu.</p><blockquote><p>Yazarın sözü</p></blockquote>', 'en' => '<p>Born from a photograph.</p>']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertStringContainsString('Bir fotoğraftan doğdu.', $book->fresh()->t('story', 'tr'));

        $this->get(route('tr.books.show', 'hikayeli-kitap'))->assertOk()
            ->assertSee('Kitabın hikâyesi')->assertSee('Nasıl doğdu')->assertSee('Yazarın sözü');
        $this->get(route('en.books.show', 'hikayeli-kitap'))->assertOk()
            ->assertSee('The story of the book')->assertSee('Born from a photograph.');

        // hikâye boşsa bölüm hiç görünmez
        $book->update(['story' => null]);
        $this->get(route('tr.books.show', 'hikayeli-kitap'))->assertOk()->assertDontSee('Kitabın hikâyesi');
    }

    public function test_genres_are_created_and_renamed_inside_the_book_form(): void
    {
        $this->login();
        $imprint = Imprint::query()->firstOrFail();
        $book = Book::create(['imprint_id' => $imprint->id, 'title' => 'Deneme kitabı', 'slug' => 'deneme-kitabi']);
        $genre = Tag::create(['type' => 'genre', 'name' => ['tr' => 'Romn', 'en' => 'Novl']]);
        $other = Tag::create(['type' => 'genre', 'name' => ['tr' => 'Şiir']]);
        $book->tags()->attach($genre);

        $page = Livewire::test(EditBook::class, ['record' => $book->getRouteKey()]);
        $page->callAction(TestAction::make('renameTags')->schemaComponent('tags'), ['items' => [['id' => $genre->id, 'tr' => 'Roman', 'en' => 'Novel']]])
            ->assertHasNoActionErrors();

        $this->assertEquals(['tr' => 'Roman', 'en' => 'Novel'], array_intersect_key($genre->fresh()->name, ['tr' => 1, 'en' => 1]));
        $this->assertSame('Şiir', $other->fresh()->t('name'), 'seçili olmayan tür değişmez');

        // yeni tür kutunun içinden eklenir
        $page->callAction(TestAction::make('createOption')->schemaComponent('tags'), ['name' => ['tr' => 'Deneme', 'en' => 'Essay']])
            ->assertHasNoActionErrors();
        $this->assertTrue(Tag::query()->where('type', 'genre')->get()->contains(fn (Tag $t) => $t->t('name') === 'Deneme'));

        // ayrı liste menüde yok
        $this->get(WritingsSection::getUrl())->assertDontSee(TagResource::getUrl(), false)->assertDontSee('Türler ve etiketler');
    }

    public function test_extra_pages_cannot_break_the_home_page(): void
    {
        $this->login();
        $home = Page::homePage();

        // listede ana sayfa yok, boşken açıklama görünür
        Livewire::test(ListPages::class)->assertCanNotSeeTableRecords([$home])->assertSee('Henüz ek sayfa yok');

        // yeni sayfa her zaman standart sayfa olur, şablon seçilemez
        Livewire::test(CreatePage::class)->assertFormFieldDoesNotExist('template')
            ->fillForm(['title' => ['tr' => 'Künye'], 'slug' => 'kunye', 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $extra = Page::query()->where('slug', 'kunye')->firstOrFail();
        $this->assertSame('default', $extra->template);
        $this->assertTrue(Page::homePage()->is($home), 'ana sayfa değişmez');
        Livewire::test(ListPages::class)->assertCanSeeTableRecords([$extra])->assertCanNotSeeTableRecords([$home]);

        // ana sayfa kaydedilince şablonu, adresi ve yayın durumu korunur
        Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
            ->assertFormFieldDoesNotExist('template')->assertFormFieldHidden('is_published')->assertFormFieldHidden('slug')
            ->call('save')->assertHasNoFormErrors();
        $home->refresh();
        $this->assertSame(['home', true], [$home->template, (bool) $home->is_published]);
        $this->get('/')->assertOk();
    }

    public function test_appearance_is_only_for_the_super_admin(): void
    {
        $this->login('editor');
        $this->get(Appearance::getUrl())->assertForbidden();
        $this->get(WritingsSection::getUrl())->assertOk()->assertDontSee(Appearance::getUrl(), false);
    }

    public function test_menu_offers_page_links_only_when_extra_pages_exist(): void
    {
        $this->login();
        $this->assertSame(['route', 'url'], array_keys(MenuItemResource::linkTypes()));
        // zaten bir sayfaya bağlı eski kayıt seçeneğini kaybetmez
        $this->assertArrayHasKey('page', MenuItemResource::linkTypes(new MenuItem(['link_type' => 'page'])));

        Page::create(['title' => ['tr' => 'Künye'], 'slug' => 'kunye', 'is_published' => true, 'blocks' => []]);
        $this->assertSame(['route', 'page', 'url'], array_keys(MenuItemResource::linkTypes()));
        // menü ekranı açılır, düzenleme penceresi hatasız kurulur
        Livewire::test(ManageMenuItems::class)->mountTableAction('edit', MenuItem::query()->firstOrFail())->assertHasNoErrors();
    }

    public function test_home_editor_points_to_the_section_screen(): void
    {
        $this->login();
        $this->get(PageResource::getUrl('edit', ['record' => Page::homePage()]))
            ->assertOk()->assertSee(WritingsSection::getUrl(), false);
    }
}
