<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sitenin tüm içerik tabloları.
 * Çok dilli alanlar JSON olarak tutulur: {"tr": "...", "en": "..."}
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('slug')->unique();
            $t->string('template')->default('default'); // home, default
            $t->json('blocks')->nullable();
            $t->json('seo')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('location')->default('header'); // header, footer, social
            $t->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $t->json('label');
            $t->string('link_type')->default('route'); // route, page, url
            $t->string('route_name')->nullable();
            $t->foreignId('page_id')->nullable()->constrained()->nullOnDelete();
            $t->string('url')->nullable();
            $t->boolean('new_tab')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('imprints', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('short_name')->nullable(); // kitap sırtında görünen
            $t->string('slug')->unique();
            $t->json('tagline')->nullable();
            $t->json('description')->nullable();
            $t->json('story')->nullable();
            $t->string('founded_year')->nullable();
            $t->string('editor')->nullable();
            $t->string('color', 20)->default('#6E1A1F');
            $t->string('text_color', 20)->default('#F1E3CC');
            $t->unsignedSmallInteger('spine_height')->default(130);
            $t->string('website')->nullable();
            $t->json('socials')->nullable();
            $t->json('seo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('people', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->json('bio')->nullable();
            $t->string('website')->nullable();
            $t->boolean('is_discovery')->default(false); // keşfettiği yazar
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->string('type')->default('general'); // genre, post, archive, general
            $t->json('name');
            $t->string('slug');
            $t->timestamps();
            $t->unique(['type', 'slug']);
        });

        Schema::create('taggables', function (Blueprint $t) {
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->morphs('taggable');
            $t->unique(['tag_id', 'taggable_id', 'taggable_type']);
        });

        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subtitle')->nullable();
            $t->string('original_title')->nullable();
            $t->string('slug')->unique();
            $t->foreignId('imprint_id')->nullable()->constrained()->nullOnDelete();
            $t->string('isbn', 32)->nullable();
            $t->unsignedInteger('page_count')->nullable();
            $t->date('published_on')->nullable();
            $t->string('edition')->nullable();
            $t->string('format')->nullable();
            $t->json('description')->nullable();
            $t->json('excerpt')->nullable();
            $t->json('purchase_links')->nullable();
            $t->string('cover_color', 20)->nullable();
            $t->boolean('is_own')->default(false); // Yelda Cumalıoğlu'nun kendi kitabı
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true);
            $t->json('seo')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('book_person', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $t->string('role')->default('author'); // author, translator, illustrator, editor
            $t->unsignedInteger('sort')->default(0);
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('slug')->unique();
            $t->json('excerpt')->nullable();
            $t->json('body')->nullable();
            $t->string('category')->nullable();
            $t->string('source_name')->nullable(); // ilk yayımlandığı yer
            $t->string('source_url')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->json('seo')->nullable();
            $t->timestamps();
        });

        Schema::create('archive_collections', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('slug')->unique();
            $t->json('description')->nullable();
            $t->string('visibility')->default('public'); // public, unlisted, private
            $t->string('share_token', 40)->nullable()->unique();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('archive_items', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('slug')->unique();
            $t->string('type')->default('photo'); // photo, document, video, audio, clipping, letter, award, other
            $t->json('description')->nullable();
            $t->date('date')->nullable();
            $t->string('date_precision')->default('day'); // day, month, year, decade, unknown
            $t->string('location')->nullable();
            $t->string('source')->nullable();
            $t->string('source_url')->nullable();
            $t->string('credit')->nullable();
            $t->string('embed_url')->nullable();
            $t->longText('extracted_text')->nullable();
            $t->string('visibility')->default('public');
            $t->string('share_token', 40)->nullable()->unique();
            $t->boolean('is_featured')->default(false);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->index(['visibility', 'type']);
        });

        Schema::create('archive_collection_item', function (Blueprint $t) {
            $t->foreignId('archive_collection_id')->constrained()->cascadeOnDelete();
            $t->foreignId('archive_item_id')->constrained()->cascadeOnDelete();
            $t->primary(['archive_collection_id', 'archive_item_id']);
        });

        Schema::create('archive_item_person', function (Blueprint $t) {
            $t->foreignId('archive_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $t->primary(['archive_item_id', 'person_id']);
        });

        Schema::create('press_items', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('outlet');
            $t->string('type')->default('interview'); // interview, news, tv, radio, podcast, article
            $t->date('published_on')->nullable();
            $t->string('url')->nullable();
            $t->json('excerpt')->nullable();
            $t->json('quote')->nullable();
            $t->string('author')->nullable();
            $t->foreignId('archive_item_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });

        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->string('slug')->unique();
            $t->string('type')->default('talk'); // talk, fair, award, signing, panel, launch
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->nullable();
            $t->string('venue')->nullable();
            $t->string('city')->nullable();
            $t->json('description')->nullable();
            $t->string('url')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });

        Schema::create('timeline_entries', function (Blueprint $t) {
            $t->id();
            $t->json('period'); // "2006", "1990'lar", "Bugün"
            $t->json('title');
            $t->json('body')->nullable();
            $t->json('detail')->nullable(); // Hakkımda sayfasındaki uzun anlatım
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('quotes', function (Blueprint $t) {
            $t->id();
            $t->json('text'); // vurgulanacak kısım *yıldız* ile
            $t->string('source')->nullable();
            $t->string('year')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->string('topic')->nullable();
            $t->string('name');
            $t->string('email');
            $t->string('phone')->nullable();
            $t->string('organization')->nullable();
            $t->text('body');
            $t->string('locale', 5)->default('tr');
            $t->string('ip', 45)->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('locale', 5)->default('tr');
            $t->string('token', 64)->unique();
            $t->timestamp('consent_at')->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path')->unique();
            $t->string('to_url');
            $t->unsignedSmallInteger('status_code')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['redirects', 'subscribers', 'messages', 'quotes', 'timeline_entries', 'events', 'press_items',
            'archive_item_person', 'archive_collection_item', 'archive_items', 'archive_collections', 'posts',
            'book_person', 'books', 'taggables', 'tags', 'people', 'imprints', 'menu_items', 'pages', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
