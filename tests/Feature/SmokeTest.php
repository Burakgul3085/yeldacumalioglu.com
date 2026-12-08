<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Tüm ön yüz ve yönetim sayfalarının hatasız açıldığını doğrular.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('archive');
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/en', '/portre', '/yayinevleri', '/kalemimden', '/arsiv', '/basinda', '/etkinlikler',
            '/iletisim', '/ara?q=destek', '/kvkk', '/cerez-politikasi', '/sitemap.xml', '/robots.txt',
            '/en/portrait', '/en/imprints', '/en/archive'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/kitaplar')->assertStatus(301)->assertRedirect('/yayinevleri');
        $this->get('/en/books')->assertStatus(301)->assertRedirect('/en/imprints');
        $this->get('/yazarlar')->assertStatus(301)->assertRedirect('/yayinevleri');
        $this->get('/en/authors/ornek')->assertStatus(301)->assertRedirect('/en/imprints');
        $this->get('/hikaye')->assertStatus(301)->assertRedirect('/portre');
        $this->get('/en/story')->assertStatus(301)->assertRedirect('/en/portrait');
        $this->get('/basin-kiti')->assertStatus(301)->assertRedirect('/portre#kisaca');
        $this->get('/en/press-kit')->assertStatus(301)->assertRedirect('/en/portrait#kisaca');
        $this->get('/portre')->assertSee('id="kisaca"', false);
        $this->get('/olmayan-sayfa')->assertNotFound();
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::create(['name' => 'Test', 'email' => 'test@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $admin->assignRole('super-admin');

        $this->get('/yonetim')->assertRedirect();
        $this->actingAs($admin);

        $routes = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with((string) $r->getName(), 'filament.admin.') && in_array('GET', $r->methods()))
            ->reject(fn (Route $r) => str_contains($r->uri(), 'logout') || str_contains($r->getName(), 'auth.'));

        $checked = 0;
        foreach ($routes as $route) {
            $params = $route->parameterNames();
            if ($params === []) {
                $this->get('/'.$route->uri())->assertOk();
                $checked++;

                continue;
            }
            if ($params === ['record']) {
                $model = $this->modelFor($route);
                if ($model && ($record = $model::query()->first())) {
                    $this->get(route($route->getName(), ['record' => $record->getRouteKey()]))->assertOk();
                    $checked++;
                }
            }
        }

        $this->assertGreaterThan(20, $checked);
    }

    public function test_admin_forms_save_without_errors(): void
    {
        $admin = User::create(['name' => 'Test', 'email' => 'test@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $admin->assignRole('super-admin');
        $this->actingAs($admin);

        \Livewire\Livewire::test(\App\Filament\Pages\Settings::class)->call('save')->assertHasNoErrors();

        $edits = [
            \App\Filament\Resources\Pages\EditPage::class => \App\Models\Page::class,
            \App\Filament\Resources\Books\EditBook::class => \App\Models\Book::class,
            \App\Filament\Resources\Imprints\EditImprint::class => \App\Models\Imprint::class,
            \App\Filament\Resources\People\EditPerson::class => \App\Models\Person::class,
            \App\Filament\Resources\Events\EditEvent::class => \App\Models\Event::class,
            \App\Filament\Resources\PressItems\EditPressItem::class => \App\Models\PressItem::class,
            \App\Filament\Resources\TimelineEntries\EditTimelineEntry::class => \App\Models\TimelineEntry::class,
        ];
        foreach ($edits as $page => $model) {
            $record = $model::query()->firstOrFail();
            \Livewire\Livewire::test($page, ['record' => $record->getRouteKey()])->call('save')->assertHasNoErrors();
        }

        $this->get('/')->assertOk();
    }

    public function test_imprint_books_tab_lists_books_and_prefills_new_book(): void
    {
        $admin = User::create(['name' => 'Test', 'email' => 'test2@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $admin->assignRole('super-admin');
        $this->actingAs($admin);

        $imprint = \App\Models\Imprint::query()->whereHas('books')->firstOrFail();
        $book = $imprint->books()->firstOrFail();

        // yayınevi düzenleme sayfasındaki "Kitapları" sekmesi o yayınevinin kitaplarını listeler
        \Livewire\Livewire::test(\App\Filament\Resources\Imprints\RelationManagers\BooksRelationManager::class, [
            'ownerRecord' => $imprint,
            'pageClass' => \App\Filament\Resources\Imprints\EditImprint::class,
        ])->assertOk()->assertCanSeeTableRecords([$book]);

        // "Yeni kitap ekle" ile açılan formda yayınevi seçili gelir
        $this->get(\App\Filament\Resources\Books\BookResource::getUrl('create', ['yayinevi' => $imprint->getKey()]))->assertOk();
        \Livewire\Livewire::withQueryParams(['yayinevi' => $imprint->getKey()])
            ->test(\App\Filament\Resources\Books\CreateBook::class)
            ->assertSchemaStateSet(['imprint_id' => $imprint->getKey()]);

        // yayınevi sayfası: vitrin + sayfa başına 12 kitaplık raf
        $this->get(lroute('imprints.show', $imprint->slug))->assertOk()->assertSee('id="kitaplik"', false);
    }

    /** @return class-string|null */
    private function modelFor(Route $route): ?string
    {
        $page = $route->getAction('controller');
        $page = is_string($page) ? explode('@', $page)[0] : null;

        return $page && method_exists($page, 'getResource') ? $page::getResource()::getModel() : null;
    }
}
