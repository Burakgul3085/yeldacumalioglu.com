<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveCollections\EditArchiveCollection;
use App\Filament\Resources\ArchiveCollections\RelationManagers\ItemsRelationManager;
use App\Models\ArchiveCollection;
use App\Models\ArchiveItem;
use App\Models\User;
use App\Services\ArchiveImporter;
use App\Support\Uploads;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Yükleme zincirinin her halkası aynı sınırları kullanmalı:
 * fotoğraf 30 MB, PDF 100 MB, video 150 MB.
 */
class UploadLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_layer_allows_the_largest_file(): void
    {
        // Livewire geçici yüklemesi (eskiden 12 MB) ve Media Library (eskiden 10 MB)
        $this->assertSame(['required', 'file', 'max:153600'], config('livewire.temporary_file_upload.rules'));
        $this->assertSame(150 * 1024 * 1024, config('media-library.max_file_size'));
        // paket varsayılanları korunur (ayar dosyası yalnızca bir anahtarı değiştirir)
        $this->assertSame('gd', config('media-library.image_driver'));
        $this->assertNotEmpty(config('livewire.temporary_file_upload.preview_mimes'));
    }

    public function test_each_file_type_has_its_own_limit(): void
    {
        $check = fn (UploadedFile $file) => Validator::make(['f' => $file], ['f' => [Uploads::perTypeRule()]]);

        $this->assertTrue($check(UploadedFile::fake()->create('foto.jpg', 29 * 1024, 'image/jpeg'))->passes());
        $tooBig = $check(UploadedFile::fake()->create('buyuk-foto.jpg', 31 * 1024, 'image/jpeg'));
        $this->assertTrue($tooBig->fails());
        $this->assertStringContainsString('Fotoğraflar en fazla 30 MB', $tooBig->errors()->first());
        $this->assertStringContainsString('buyuk-foto.jpg', $tooBig->errors()->first());

        $this->assertTrue($check(UploadedFile::fake()->create('belge.pdf', 99 * 1024, 'application/pdf'))->passes());
        $this->assertTrue($check(UploadedFile::fake()->create('belge.pdf', 101 * 1024, 'application/pdf'))->fails());

        $this->assertTrue($check(UploadedFile::fake()->create('film.mp4', 149 * 1024, 'video/mp4'))->passes());
        $this->assertTrue($check(UploadedFile::fake()->create('film.mp4', 151 * 1024, 'video/mp4'))->fails());
    }

    public function test_bulk_archive_upload_keeps_names_and_isolates_failures(): void
    {
        Storage::fake('archive');
        Storage::fake('local');
        $album = ArchiveCollection::create(['title' => ['tr' => 'Deneme'], 'slug' => 'deneme']);

        Storage::disk('local')->put('bulk-upload/a1.png', UploadedFile::fake()->image('x.png', 40, 30)->getContent());
        Storage::disk('local')->put('bulk-upload/a2.png', UploadedFile::fake()->image('y.png', 40, 30)->getContent());
        $names = ['bulk-upload/a1.png' => 'Fuar Açılışı 1998.png', 'bulk-upload/a2.png' => 'Mektup.png'];

        $result = app(ArchiveImporter::class)->importUploaded(array_keys($names), $album, $names);

        $this->assertSame(['count' => 2, 'failed' => []], $result);
        $media = $album->items()->get()->map(fn ($i) => $i->getFirstMedia('files'));
        $this->assertSame(['fuar-acilisi-1998.png', 'mektup.png'], $media->pluck('file_name')->sort()->values()->all());
        $this->assertSame('Fuar Açılışı 1998', $media->firstWhere('file_name', 'fuar-acilisi-1998.png')->name);

        // kaydedilemeyen dosya diğerlerini durdurmaz, boş kayıt bırakmaz, adıyla bildirilir
        config(['media-library.max_file_size' => 10]);
        Storage::disk('local')->put('bulk-upload/b1.png', UploadedFile::fake()->image('z.png', 40, 30)->getContent());
        $before = $album->items()->count();

        $result = app(ArchiveImporter::class)->importUploaded(['bulk-upload/b1.png'], $album, ['bulk-upload/b1.png' => 'Bozuk.png']);

        $this->assertSame(['count' => 0, 'failed' => ['Bozuk.png']], $result);
        $this->assertSame($before, $album->items()->count());
        $this->assertSame(2, ArchiveItem::count());
    }

    public function test_album_bulk_upload_shows_limit_error_and_accepts_valid_files(): void
    {
        Storage::fake('local');
        Storage::fake('archive');
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel('admin');
        $user = User::create(['name' => 'T', 'email' => 't@example.test', 'password' => 'Secret-pass-1', 'is_active' => true]);
        $user->assignRole('super-admin');
        $this->actingAs($user);
        $album = ArchiveCollection::create(['title' => ['tr' => 'Deneme'], 'slug' => 'deneme']);
        $manager = fn () => Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditArchiveCollection::class]);

        // 30 MB üstü fotoğraf: kayıt oluşmaz, nedeni alanın altında yazar (eskiden sunucu hatası verip sessiz kalıyordu)
        $manager()->callAction(TestAction::make('upload')->table(), ['files' => [UploadedFile::fake()->create('buyuk.jpg', 33 * 1024, 'image/jpeg')]])
            ->assertHasActionErrors(['files']);
        $this->assertSame(0, $album->items()->count());

        // geçerli fotoğraf: albüme kayıt olarak eklenir
        $manager()->callAction(TestAction::make('upload')->table(), ['files' => [UploadedFile::fake()->image('foto.jpg', 60, 40)]])
            ->assertHasNoActionErrors();
        $this->assertSame(1, $album->items()->count());
    }

    public function test_memory_limit_is_raised_only_upwards(): void
    {
        $original = ini_get('memory_limit');
        try {
            ini_set('memory_limit', '256M');
            Uploads::raiseMemoryLimit();
            $this->assertSame('1024M', ini_get('memory_limit'));

            ini_set('memory_limit', '2048M');
            Uploads::raiseMemoryLimit();
            $this->assertSame('2048M', ini_get('memory_limit'));
        } finally {
            ini_set('memory_limit', $original);
        }
    }
}
