<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timeline_entries', function (Blueprint $t) {
            $t->json('image_caption')->nullable()->after('detail');   // ana fotoğrafın altyazısı (tr/en)
            $t->string('image_meta', 80)->nullable()->after('image_caption'); // "Ankara, 1998"
            $t->json('gallery')->nullable()->after('image_meta');     // [{image, caption:{tr,en}}]
            $t->json('quote')->nullable()->after('gallery');          // öne çıkan alıntı (tr/en)
            $t->string('quote_by', 120)->nullable()->after('quote');
            $t->string('layout', 10)->default('auto')->after('quote_by'); // auto | left | right
        });
    }

    public function down(): void
    {
        Schema::table('timeline_entries', function (Blueprint $t) {
            $t->dropColumn(['image_caption', 'image_meta', 'gallery', 'quote', 'quote_by', 'layout']);
        });
    }
};
