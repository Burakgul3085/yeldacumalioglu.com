<?php

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Ana sayfa başlıkları yenilendi: "Raftaki evler" → "Kitapların doğduğu evler",
 * "Arşivden sayfalar" → "Zamanın tanıkları". Yalnızca hâlâ eski hazır metni taşıyan
 * başlıklar değişir; panelden elle yazılmış bir başlığa dokunulmaz.
 * Kaldırılan Kitaplar ve Yazarlar sayfalarının menü bağlantıları da silinir.
 */
return new class extends Migration
{
    private const HEADINGS = [
        'shelf' => [
            'tr' => ['Raftaki *evler*', 'Kitapların doğduğu *evler*'],
            'en' => ['Houses on the *shelf*', 'Houses where books are *born*'],
        ],
        'archive' => [
            'tr' => ['Arşivden *sayfalar*', 'Zamanın *tanıkları*'],
            'en' => ['Pages from the *archive*', '*Witnesses* of time'],
        ],
    ];

    public function up(): void
    {
        $home = Page::where('slug', 'ana-sayfa')->first();
        if ($home && is_array($home->blocks)) {
            $blocks = $home->blocks;
            $changed = false;
            foreach ($blocks as $i => $block) {
                foreach (self::HEADINGS[$block['type'] ?? ''] ?? [] as $locale => [$old, $new]) {
                    if (trim((string) data_get($block, "data.heading.{$locale}")) === $old) {
                        $blocks[$i]['data']['heading'][$locale] = $new;
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                $home->blocks = $blocks;
                $home->save();
            }
        }

        MenuItem::where('link_type', 'route')->whereIn('route_name', ['books.index', 'people.index'])->delete();
    }

    public function down(): void
    {
        //
    }
};
