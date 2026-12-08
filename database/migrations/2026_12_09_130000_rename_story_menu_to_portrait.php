<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * Biyografi sayfasının adı "Hikâye" yerine "Portre" (EN: Portrait) oldu.
 * Menüdeki bağlantı yalnızca hâlâ eski hazır adı taşıyorsa güncellenir; panelden
 * elle verilmiş bir ada dokunulmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        MenuItem::where('link_type', 'route')->where('route_name', 'about')->get()
            ->each(function (MenuItem $item) {
                $label = (array) $item->label;
                $changed = false;
                if (in_array(trim((string) ($label['tr'] ?? '')), ['Hikâye', 'Hikaye'], true)) {
                    $label['tr'] = 'Portre';
                    $changed = true;
                }
                if (trim((string) ($label['en'] ?? '')) === 'Story') {
                    $label['en'] = 'Portrait';
                    $changed = true;
                }
                if ($changed) {
                    $item->label = $label;
                    $item->save();
                }
            });
    }

    public function down(): void
    {
        //
    }
};
