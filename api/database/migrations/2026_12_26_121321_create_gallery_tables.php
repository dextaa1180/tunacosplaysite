<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false));

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('cosplayers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('avatar')->nullable();
            $t->text('bio')->nullable();
            $t->string('social_url')->nullable();
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->foreignId('cosplayer_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('character')->nullable();
            $t->string('series')->nullable();
            $t->string('series_slug')->nullable()->index();
            $t->json('tags')->nullable();
            $t->string('thumbnail')->nullable();
            $t->string('hero_image')->nullable();
            $t->unsignedInteger('photo_count')->default(0);
            $t->unsignedInteger('video_count')->default(0);
            $t->string('file_size')->nullable();
            $t->string('unzip_password')->nullable();
            $t->text('description')->nullable();
            $t->string('status')->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->timestamp('notified_at')->nullable();
            $t->unsignedBigInteger('total_views')->default(0);
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });

        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('type')->default('image');
            $t->string('path')->nullable();
            $t->string('url', 2048)->nullable();
            $t->string('poster')->nullable();
            $t->string('alt')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('download_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('provider');
            $t->string('url', 2048);
            $t->timestamps();
        });

        // Alamat IP tidak disimpan, hanya sidik harian yang tidak bisa dibalik.
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->string('provider')->default('');
            $t->string('visitor_hash', 64);
            $t->date('day');
            $t->timestamps();
            $t->unique(['day', 'visitor_hash', 'post_id', 'type', 'provider']);
            $t->index(['type', 'day', 'post_id']);
        });
    }

    public function down(): void
    {
        foreach (['events', 'download_links', 'media', 'posts', 'cosplayers', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
