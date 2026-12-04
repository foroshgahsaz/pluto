<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('article_edit_locks')) {
            Schema::create('article_edit_locks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->unique('article_id');
                $table->index('expires_at');
            });
        }

        if (! Schema::hasTable('site_syndication_channels')) {
            Schema::create('site_syndication_channels', function (Blueprint $table) {
                $table->id();
                $table->foreignId('site_id')->constrained()->cascadeOnDelete();
                $table->string('platform', 20);
                $table->boolean('is_enabled')->default(false);
                $table->text('bot_token')->nullable();
                $table->string('chat_id')->nullable();
                $table->string('label')->nullable();
                $table->timestamps();

                $table->unique(['site_id', 'platform'], 'site_synd_ch_site_platform_uniq');
            });
        }

        if (! Schema::hasTable('article_syndication_logs')) {
            Schema::create('article_syndication_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained()->cascadeOnDelete();
                $table->foreignId('site_syndication_channel_id')->constrained()->cascadeOnDelete();
                $table->string('status', 20);
                $table->text('response_excerpt')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['article_id', 'site_syndication_channel_id'], 'art_syn_log_art_channel_idx');
            });
        }

        if (! Schema::hasTable('article_view_hourly')) {
            Schema::create('article_view_hourly', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained()->cascadeOnDelete();
                $table->timestamp('hour_start');
                $table->unsignedInteger('views')->default(0);

                $table->unique(['article_id', 'hour_start'], 'art_view_hourly_art_hour_uniq');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('article_view_hourly');
        Schema::dropIfExists('article_syndication_logs');
        Schema::dropIfExists('site_syndication_channels');
        Schema::dropIfExists('article_edit_locks');
    }
};