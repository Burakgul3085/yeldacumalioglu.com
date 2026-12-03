<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * İlk yönetici .env içindeki ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD değerlerinden oluşturulur.
 * Şifre koda yazılmaz; ilk girişten sonra panelden değiştirilmelidir.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD tanımlı değil; yönetici oluşturulmadı.');

            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->fill(['name' => env('ADMIN_NAME', 'Yönetici'), 'password' => $password, 'is_active' => true])->save();
            $this->command?->info("Yönetici oluşturuldu: {$email}");
        }
        $user->syncRoles(['super-admin']);
    }
}
