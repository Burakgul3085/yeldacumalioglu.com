<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ana sayfadaki 3D raf için cilt ayrıntıları: kitap kalınlığı, cilt dokusu, baskı (varak) rengi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imprints', function (Blueprint $t) {
            $t->unsignedTinyInteger('spine_width')->default(62)->after('spine_height');
            $t->string('binding', 20)->default('cloth')->after('spine_width'); // cloth, leather, paper
            $t->string('foil', 20)->default('gold')->after('binding');         // gold, silver, blind
        });
    }

    public function down(): void
    {
        Schema::table('imprints', function (Blueprint $t) {
            $t->dropColumn(['spine_width', 'binding', 'foil']);
        });
    }
};
