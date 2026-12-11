<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kitap sayfasındaki uzun anlatım: kitabın hikâyesi, yazarın kitap hakkında söyledikleri (tr/en). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->json('story')->nullable()->after('excerpt');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('story');
        });
    }
};
