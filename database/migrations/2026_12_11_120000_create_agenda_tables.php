<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Panel ajandası: kişiye özel kayıtlar (not, randevu, yapılacak, yıl dönümü), tekrarlar ve
 * e-posta hatırlatıcıları. Gönderilen her hatırlatıcı kaydedilir ki aynısı iki kez gitmesin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->date('starts_on');
            $table->time('start_time')->nullable();     // boş: tüm gün
            $table->time('end_time')->nullable();
            $table->string('color', 12)->default('wine');
            $table->string('repeat', 10)->default('none'); // none, daily, weekly, monthly, yearly
            $table->date('repeat_until')->nullable();
            $table->json('reminders')->nullable();      // ["at","15m","1h","1d","1w","morning"]
            $table->json('done_dates')->nullable();      // tamamlanan günler (tekrarlıda her gün ayrı)
            $table->timestamps();

            $table->index(['user_id', 'starts_on']);
        });

        Schema::create('agenda_reminders_sent', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_entry_id')->constrained()->cascadeOnDelete();
            $table->dateTime('fire_at');
            $table->timestamp('sent_at');

            $table->unique(['agenda_entry_id', 'fire_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('agenda_digest')->default(true);
            $table->date('agenda_digest_sent_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['agenda_digest', 'agenda_digest_sent_on']);
        });
        Schema::dropIfExists('agenda_reminders_sent');
        Schema::dropIfExists('agenda_entries');
    }
};
