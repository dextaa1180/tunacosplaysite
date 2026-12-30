<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value');
            $table->timestamps();
        });

        // post_id sengaja tanpa foreign key: id pesan masih diperlukan untuk menghapus pesan setelah post dihapus.
        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id')->index();
            $table->string('chat_id');
            $table->unsignedBigInteger('message_id');
            $table->timestamps();
            $table->unique(['post_id', 'chat_id']);
        });

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('visitor_hash', 64);
            $table->string('first_path', 300);
            $table->string('last_path', 300);
            $table->string('referrer', 500)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
            $table->unique(['day', 'visitor_hash']);
        });

        Schema::table('media', fn (Blueprint $table) => $table->string('poster_url', 2048)->nullable());
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('notified_at'));
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->timestamp('notified_at')->nullable());
        Schema::table('media', fn (Blueprint $table) => $table->dropColumn('poster_url'));
        foreach (['site_visits', 'telegram_messages', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
