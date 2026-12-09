<?php

namespace Tests\Feature;

use App\Filament\Pages\Backups;
use App\Filament\Resources\Activities\ManageActivities;
use App\Filament\Resources\ArchiveCollections\ArchiveCollectionResource;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Books\CreateBook;
use App\Filament\Resources\Users\EditUser;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Panel denetiminde düzeltilen kuralların geri gelmemesi için.
 */
class PanelRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);
        $this->admin = $this->makeUser('admin@example.test', 'super-admin');
        Filament::setCurrentPanel('admin');
    }

    private function makeUser(string $email, ?string $role): User
    {
        $user = User::create(['name' => 'Test', 'email' => $email, 'password' => 'Secret-pass-1', 'is_active' => true]);
        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    public function test_panel_access_requires_a_role(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($this->makeUser('rolsuz@example.test', null)->canAccessPanel($panel));
        $this->assertTrue($this->admin->canAccessPanel($panel));

        $this->actingAs($this->makeUser('arsiv@example.test', 'archivist'));
        $this->assertTrue(ArchiveCollectionResource::canAccess());
        $this->assertFalse(BookResource::canAccess());
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditUser::class, ['record' => $this->admin->getKey()])
            ->assertActionHidden('delete')
            ->assertFormFieldDisabled('is_active');

        $other = $this->makeUser('diger@example.test', 'editor');
        Livewire::test(EditUser::class, ['record' => $other->getKey()])
            ->assertActionVisible('delete')
            ->assertFormFieldEnabled('is_active');
    }

    public function test_book_needs_an_imprint_unless_it_is_her_own(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateBook::class)
            ->fillForm(['title' => 'Yayınevsiz', 'is_own' => false, 'imprint_id' => null])
            ->call('create')
            ->assertHasFormErrors(['imprint_id' => 'required']);

        Livewire::test(CreateBook::class)
            ->fillForm(['title' => 'Kendi kitabı', 'is_own' => true, 'imprint_id' => null, 'contributors' => []])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_activity_log_can_be_bulk_deleted_and_pruned(): void
    {
        $this->actingAs($this->admin);
        foreach (range(1, 4) as $i) {
            activity()->event('updated')->log("kayıt {$i}");
        }
        Activity::query()->whereIn('description', ['kayıt 1', 'kayıt 2'])->update(['created_at' => now()->subDays(200)]);
        $total = Activity::count();

        // seçilenleri toplu silme
        $picked = Activity::query()->where('description', 'kayıt 3')->get();
        Livewire::test(ManageActivities::class)->callTableBulkAction('delete', $picked);
        $this->assertSame($total - 1, Activity::count());

        // 6 aydan eski kayıtları temizleme: yenilere dokunmaz
        Livewire::test(ManageActivities::class)->callAction('prune', data: ['days' => 180])->assertHasNoActionErrors();
        $this->assertSame(0, Activity::query()->whereIn('description', ['kayıt 1', 'kayıt 2'])->count());
        $this->assertSame(1, Activity::query()->where('description', 'kayıt 4')->count());

        // tümünü temizleme
        Livewire::test(ManageActivities::class)->callAction('prune', data: ['days' => 0]);
        $this->assertSame(0, Activity::count());
    }

    public function test_backup_failure_is_explained_in_turkish(): void
    {
        $this->assertStringContainsString('DB_DUMP_BINARY_PATH', Backups::failureReason("'\"mysqldump\"' is not recognized as an internal or external command"));
        $this->assertStringContainsString('DB_DUMP_BINARY_PATH', Backups::failureReason('sh: 1: mysqldump: not found'));
        $this->assertStringContainsString('MySQL', Backups::failureReason("mysqldump: Got error: 2004: Can't create TCP/IP socket (10106)"));
        $this->assertStringContainsString('laravel.log', Backups::failureReason('something odd'));

        // web isteğinde $_SERVER'da olmayan sistem değişkenleri yedek sürecine aktarılır
        $path = $_SERVER['PATH'] ?? null;
        unset($_SERVER['PATH']);
        Backups::exposeSystemEnvironment();
        $this->assertSame(getenv('PATH'), $_SERVER['PATH']);
        $_SERVER['PATH'] = $path ?? $_SERVER['PATH'];
    }

    public function test_backup_buttons_work(): void
    {
        Storage::fake('backups');
        Storage::disk('backups')->put('Yedek/2026-01-01.zip', 'zip');
        $this->actingAs($this->admin);

        Livewire::test(Backups::class)
            ->assertSeeHtml('wire:click="download(')
            ->call('download', 'Yedek/2026-01-01.zip')
            ->assertFileDownloaded('2026-01-01.zip')
            ->call('delete', 'Yedek/2026-01-01.zip');

        Storage::disk('backups')->assertMissing('Yedek/2026-01-01.zip');
    }
}
