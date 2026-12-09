<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ziyaretçi sayfalarındaki listeleme sorguları (yayında olanlar, tarihe göre sıralı) için dizinler:
 * içerik çoğaldıkça sayfalar tüm tabloyu taramadan açılır. Yalnızca dizin eklenir; veri değişmez.
 */
return new class extends Migration
{
    protected array $indexes = [
        'books' => ['books_published_on_idx' => ['is_published', 'published_on'], 'books_own_idx' => ['is_own', 'is_published']],
        'posts' => ['posts_published_at_idx' => ['is_published', 'published_at']],
        'press_items' => ['press_items_published_on_idx' => ['is_published', 'published_on']],
        'events' => ['events_starts_at_idx' => ['is_published', 'starts_at']],
        'archive_items' => ['archive_items_featured_idx' => ['is_featured']],
        'archive_collections' => ['archive_collections_visibility_sort_idx' => ['visibility', 'sort']],
        'archive_collection_item' => ['archive_collection_item_sort_idx' => ['archive_collection_id', 'sort']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $list) {
            Schema::table($table, function (Blueprint $t) use ($list) {
                foreach ($list as $name => $cols) {
                    $t->index($cols, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $list) {
            Schema::table($table, function (Blueprint $t) use ($list) {
                foreach (array_keys($list) as $name) {
                    $t->dropIndex($name);
                }
            });
        }
    }
};
