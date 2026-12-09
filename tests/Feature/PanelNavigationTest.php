<?php

namespace Tests\Feature;

use App\Filament\Pages\Sections\AboutSection;
use App\Filament\Pages\Sections\ArchiveSection;
use App\Filament\Pages\Sections\ContactSection;
use App\Filament\Resources\Books\ListBooks;
use App\Filament\Resources\Pages\EditPage;
use App\Filament\Support\SiteMap;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Panelin sitenin içindekileriyle aynı düzende olması: kartlar, numaralar, yetkiler, yol gösterme.
 */
class PanelNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('archive');
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function user(string $role): User
    {
        $user = User::create(['name' => 'Test', 'email' => "{$role}@example.test", 'password' => 'Secret-pass-1', 'is_active' => true]);
        $user->assignRole($role);

        return $user;
    }

    public function test_toc_never_repeats_a_page_and_press_contact_opens_the_form(): void
    {
        // eski kurulumlarda kalan, iletişim sayfasına giden ikinci bağlantı
        MenuItem::create(['location' => 'footer', 'label' => ['tr' => 'Basın ve röportaj', 'en' => 'Press'], 'link_type' => 'route', 'route_name' => 'contact', 'sort' => 0]);

        $toc = MenuItem::toc();
        $this->assertSame($toc->count(), $toc->map->href()->unique()->count());
        $this->assertSame('contact', $toc->last()->route_name);

        $this->get('/')->assertOk()->assertDontSee('Basın ve röportaj</span></a></li>', false)->assertSee('?konu=basin#form', false);
        $this->get('/iletisim?konu=haklar')->assertOk()->assertSee('value="haklar" checked', false);
        $this->get('/iletisim?konu=olmayan')->assertOk();
    }

    public function test_dashboard_cards_follow_the_site_contents(): void
    {
        $this->actingAs($this->user('super-admin'));

        $cards = SiteMap::cards();
        $this->assertSame('Ana sayfa', $cards[0]['title']);
        $this->assertNull($cards[0]['number']);

        // numaralı kartlar sitenin içindekileriyle aynı sırada ve aynı adla
        $numbered = array_values(array_filter($cards, fn ($c) => $c['number'] !== null));
        $toc = MenuItem::toc();
        foreach ($toc as $i => $item) {
            $this->assertSame(MenuItem::ROMANS[$i], $numbered[$i]['number']);
            $this->assertSame($item->t('label'), $numbered[$i]['title']);
        }

        $this->get('/yonetim')->assertOk()->assertSee('İçindekiler')->assertSee('Portre sayfası')->assertSee('Kalemimden sayfası')->assertSee('İletişim sayfası')->assertSee('Sitede gör');
        $this->get(AboutSection::getUrl())->assertOk();
        $this->get(ContactSection::getUrl())->assertOk();
    }

    public function test_cards_only_offer_screens_the_user_can_open(): void
    {
        $this->actingAs($this->user('archivist'));

        $cards = SiteMap::cards();
        $this->assertSame(['archive.index'], array_column($cards, 'key'));
        $this->get('/yonetim')->assertOk()->assertSee('Albümler')->assertDontSee('Portre sayfası')->assertDontSee(ArchiveSection::getUrl());
    }

    public function test_list_pages_explain_where_records_appear(): void
    {
        $this->actingAs($this->user('editor'));

        Livewire::test(ListBooks::class)
            ->assertSee('Kalemimden’de de yer alır')
            ->assertActionExists('viewOnSite');
    }

    public function test_home_page_record_cannot_be_deleted(): void
    {
        $this->actingAs($this->user('super-admin'));

        Livewire::test(EditPage::class, ['record' => Page::homePage()->getRouteKey()])->assertActionHidden('delete');

        $extra = Page::create(['title' => ['tr' => 'Ek'], 'slug' => 'ek', 'template' => 'default', 'blocks' => []]);
        Livewire::test(EditPage::class, ['record' => $extra->getRouteKey()])->assertActionVisible('delete');
    }
}
