<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * İletişim yanıtları ve e-bülten gönderimleri.
 *  - messages.replied_at + message_replies: panelden yazılan yanıtlar (kim, ne zaman, gitti mi)
 *  - subscribers.confirmed_at: çift onaylı abonelik (e-postadaki bağlantıya tıklayınca aktif olur)
 *  - newsletters + newsletter_deliveries: toplu gönderim ve kişi başı sonuç (yeniden denemede çift gitmez)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $t) {
            $t->timestamp('replied_at')->nullable()->after('read_at');
        });

        Schema::create('message_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('subject');
            $t->text('body');
            $t->timestamp('sent_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });

        Schema::table('subscribers', function (Blueprint $t) {
            $t->timestamp('confirmed_at')->nullable()->after('consent_at');
            $t->timestamp('confirmation_sent_at')->nullable()->after('confirmed_at');
        });
        // mevcut aboneler onaylı sayılır (eski formda onay adımı yoktu)
        DB::table('subscribers')->update(['confirmed_at' => DB::raw('COALESCE(consent_at, created_at)')]);

        Schema::create('newsletters', function (Blueprint $t) {
            $t->id();
            $t->string('subject');
            $t->longText('body')->nullable();
            $t->string('audience', 20)->default('all'); // all | tr | en | selected
            $t->json('subscriber_ids')->nullable();
            $t->string('status', 20)->default('draft'); // draft | sending | sent
            $t->unsignedInteger('recipients_count')->default(0);
            $t->unsignedInteger('sent_count')->default(0);
            $t->unsignedInteger('failed_count')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('newsletter_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subscriber_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email');
            $t->timestamp('sent_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
            $t->unique(['newsletter_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletters');
        Schema::table('subscribers', fn (Blueprint $t) => $t->dropColumn(['confirmed_at', 'confirmation_sent_at']));
        Schema::dropIfExists('message_replies');
        Schema::table('messages', fn (Blueprint $t) => $t->dropColumn('replied_at'));
    }
};
