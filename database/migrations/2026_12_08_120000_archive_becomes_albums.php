<?php

use App\Models\ArchiveCollection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arşiv, Yelda Hanım'ın kişisel albümlerine dönüşür:
 *  - albüm içindeki sıralama (sürükle-bırak) için pivot'a "sort",
 *  - albüm kapağını albümdeki bir fotoğraftan seçmek için "cover_item_id",
 *  - Basında'dan kopyalanmış eski örnek kayıtlar ("Basından kupürler", "İlk baskılar") ve Basında bağı kaldırılır.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('archive_collection_item', 'sort')) {
            Schema::table('archive_collection_item', function (Blueprint $t) {
                $t->unsignedInteger('sort')->default(0);
            });
        }

        if (! Schema::hasColumn('archive_collections', 'cover_item_id')) {
            Schema::table('archive_collections', function (Blueprint $t) {
                $t->foreignId('cover_item_id')->nullable()->after('share_token')->constrained('archive_items')->nullOnDelete();
            });
        }

        // eski örnek albümler ve içlerindeki kayıtlar (dosyalarıyla birlikte)
        // (albüm silinince yalnızca o albümde duran kayıtlar da silinir — bkz. ArchiveCollection::booted)
        ArchiveCollection::query()->whereIn('slug', ['basindan-kupurler', 'ilk-baskilar'])->get()->each->delete();

        // Basında artık arşive bağlanmaz
        if (Schema::hasColumn('press_items', 'archive_item_id')) {
            DB::table('press_items')->update(['archive_item_id' => null]);
        }
    }

    public function down(): void
    {
        Schema::table('archive_collections', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cover_item_id');
        });
        Schema::table('archive_collection_item', function (Blueprint $t) {
            $t->dropColumn('sort');
        });
    }
};
