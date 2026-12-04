<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('article_syndication_channels')) {
            return;
        }

        Schema::create('article_syndication_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_syndication_channel_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['article_id', 'site_syndication_channel_id'], 'art_synd_ch_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_syndication_channels');
    }
};
