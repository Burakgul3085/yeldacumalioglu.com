<?php

use App\Models\MenuItem;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * "Basın kiti" sayfası kalktı: kısa biyografi ve künye Hikâye'nin başına ("Kısaca") taşındı.
 * Panelde yazılmış bir biyografi varsa ona dokunulmaz; menüdeki eski bağlantı silinir.
 */
return new class extends Migration
{
    public function up(): void
    {
        $about = (array) Setting::get('about', []);
        $brief = ContentSeeder::aboutBrief();
        if (blank(data_get($about, 'bio.tr'))) {
            $about['bio'] = $brief['bio'];
        }
        if (empty($about['facts'])) {
            $about['facts'] = $brief['facts'];
        }
        Setting::put('about', $about);

        MenuItem::where('link_type', 'route')->where('route_name', 'presskit')->delete();
    }

    public function down(): void
    {
        //
    }
};
