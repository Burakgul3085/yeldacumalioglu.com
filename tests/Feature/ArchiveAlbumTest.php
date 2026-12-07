<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveCollections\EditArchiveCollection;
use App\Filament\Resources\ArchiveCollections\RelationManagers\ItemsRelationManager;
use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\MenuItem;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Arşiv = albümler: panelde toplu yükleme, sade form, kapak seçimi; sitede görünürlük kuralları.
 */
class ArchiveAlbumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('archive');
        Storage::fake('local');
        $this->seed([RoleSeeder::class, ContentSeeder::class]);
    }

    protected function admin(): User
    {
        $u = User::create(['name' => 'Test', 'email' => 'test@example.test', 'password' => 'secret-pass', 'is_active' => true]);
        $u->assignRole('super-admin');

        return $u;
    }

    public function test_free_text_dates_are_understood(): void
    {
        $this->assertSame(['2005-01-01', 'year'], ArchiveItem::parseDate('2005'));
        $this->assertSame(['2005-05-01', 'month'], ArchiveItem::parseDate('Mayıs 2005'));
        $this->assertSame(['2005-05-12', 'day'], ArchiveItem::parseDate('12 MAYIS 2005'));
        $this->assertSame(['2005-05-12', 'day'], ArchiveItem::parseDate('12.05.2005'));
        $this->assertSame(['1990-01-01', 'decade'], ArchiveItem::parseDate("1990'lar"));
        $this->assertSame([null, 'unknown'], ArchiveItem::parseDate(''));
        $this->assertFalse(ArchiveItem::parseDate('31 Şubat 2005'));
        $this->assertFalse(ArchiveItem::parseDate('İzmir'));

        $item = ArchiveItem::create(['title' => ['tr' => 'Deneme'], 'date_text' => 'Ekim 2011']);
        $this->assertSame('month', $item->date_precision);
        $this->assertSame('Ekim 2011', $item->fresh()->date_text);
    }

    public function test_album_upload_creates_one_record_per_file_in_order(): void
    {
        $this->actingAs($this->admin());
        $album = ArchiveCollection::create(['title' => ['tr' => 'Fuarlar'], 'visibility' => 'public']);

        Livewire::test(EditArchiveCollection::class, ['record' => $album->getRouteKey()])->assertOk();

        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditArchiveCollection::class])
            ->callTableAction('upload', data: ['files' => [
                UploadedFile::fake()->image('stant.jpg', 1200, 800),
                UploadedFile::fake()->image('imza.jpg', 600, 900),
            ]])
            ->assertHasNoTableActionErrors();

        $items = $album->items()->orderBy('archive_collection_item.sort')->get();
        $this->assertCount(2, $items);
        $this->assertSame([1, 2], $items->pluck('pivot.sort')->all());
        $this->assertTrue($items->every(fn ($i) => $i->type === 'photo' && $i->visibility === 'public'));
        $this->assertSame(1.5, $items->first()->load('media')->ratio());

        // tek kayıt: tarih tek alandan, "sitede göster" kapalı
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditArchiveCollection::class])
            ->callTableAction('create', data: ['title' => ['tr' => 'İmza günü'], 'date_text' => '12 Mayıs 2015', 'location' => 'Ankara', 'visibility' => false])
            ->assertHasNoTableActionErrors();
        $made = ArchiveItem::query()->where('title->tr', 'İmza günü')->firstOrFail();
        $this->assertSame(['2015-05-12', 'day', 'private'], [$made->date->toDateString(), $made->date_precision, $made->visibility]);
        $this->assertSame(3, (int) $album->items()->where('archive_items.id', $made->id)->first()->pivot->sort);

        // anlaşılmayan tarih kaydedilmez
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditArchiveCollection::class])
            ->callTableAction('create', data: ['title' => ['tr' => 'Yanlış'], 'date_text' => 'geçen yaz'])
            ->assertHasTableActionErrors(['date_text']);

        // kapak seçimi
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditArchiveCollection::class])
            ->callTableAction('cover', $items->last());
        $this->assertSame($items->last()->id, $album->fresh()->cover_item_id);

        // albüm silinince fotoğrafları da gider
        $album->delete();
        $this->assertSame(0, ArchiveItem::count());
    }

    public function test_visibility_follows_the_album(): void
    {
        $open = ArchiveCollection::create(['title' => ['tr' => 'Açık'], 'slug' => 'acik', 'visibility' => 'public']);
        $mine = ArchiveCollection::create(['title' => ['tr' => 'Özel'], 'slug' => 'ozel', 'visibility' => 'private']);
        $link = ArchiveCollection::create(['title' => ['tr' => 'Paylaşılan'], 'slug' => 'paylasilan', 'visibility' => 'unlisted']);
        $a = ArchiveItem::create(['title' => ['tr' => 'Herkese'], 'slug' => 'herkese']);
        $b = ArchiveItem::create(['title' => ['tr' => 'Gizli albümde'], 'slug' => 'gizli-albumde']);
        $c = ArchiveItem::create(['title' => ['tr' => 'Bağlantıyla'], 'slug' => 'baglantiyla']);
        $d = ArchiveItem::create(['title' => ['tr' => 'Kendisi gizli'], 'slug' => 'kendisi-gizli', 'visibility' => 'private']);
        $open->items()->attach([$a->id => ['sort' => 1], $d->id => ['sort' => 2]]);
        $mine->items()->attach($b->id, ['sort' => 1]);
        $link->items()->attach($c->id, ['sort' => 1]);

        $this->get('/arsiv')->assertOk()->assertSee('Açık')->assertDontSee('Özel')->assertDontSee('Paylaşılan');
        $this->get('/arsiv/album/acik')->assertOk()->assertSee('Herkese')->assertDontSee('Kendisi gizli');
        $this->get('/arsiv/herkese')->assertOk();
        $this->get('/arsiv/kendisi-gizli')->assertNotFound();
        $this->get('/arsiv/album/ozel')->assertNotFound();
        $this->get('/arsiv/gizli-albumde')->assertNotFound();
        $this->get('/arsiv/album/paylasilan')->assertNotFound();
        $this->get('/arsiv/album/paylasilan?k='.$link->share_token)->assertOk()->assertSee('Bağlantıyla');
        $this->get('/arsiv/baglantiyla?k='.$link->share_token)->assertOk();
        $this->get('/arsiv/koleksiyon/acik')->assertRedirect('/arsiv/album/acik');
        $this->assertSame(['herkese'], ArchiveItem::onSite()->pluck('slug')->all());
    }

    public function test_archive_link_appears_in_the_menu_only_with_a_published_album(): void
    {
        $this->assertTrue(MenuItem::query()->where('route_name', 'archive.index')->exists());
        $this->assertFalse(ArchiveCollection::hasPublicContent());
        $this->get('/')->assertOk()->assertDontSee('href="'.url('/arsiv').'"', false);
        $this->get('/arsiv')->assertOk()->assertSee('hazırlanıyor');

        $album = ArchiveCollection::create(['title' => ['tr' => 'İlk albüm'], 'visibility' => 'public']);
        $album->items()->attach(ArchiveItem::create(['title' => ['tr' => 'Kare']])->id, ['sort' => 1]);
        $this->assertTrue(ArchiveCollection::hasPublicContent());
        $this->get('/')->assertOk()->assertSee('href="'.url('/arsiv').'"', false);
    }
}
