<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * İlk kurulum: php artisan migrate --seed
     * Roller ve yönetici her zaman güncellenir; içerik yalnızca boş veritabanına yüklenir.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            ContentSeeder::class,
            ArchiveSeeder::class,
        ]);
    }
}
