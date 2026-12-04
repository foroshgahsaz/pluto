<?php

use App\Models\Article;
use App\Services\Editorial\ArticleShortLinkService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('format', 20)->default('text')->after('body');
            $table->string('short_code', 12)->nullable()->after('slug');
            $table->string('photographer')->nullable()->after('format');
            $table->text('gallery_caption')->nullable()->after('photographer');
            $table->foreignId('video_media_id')->nullable()->after('featured_media_id')->constrained('media')->nullOnDelete();
            $table->string('video_embed_url')->nullable()->after('video_media_id');
            $table->unsignedInteger('video_duration_seconds')->nullable()->after('video_embed_url');
            $table->boolean('show_combined_media_badge')->default(false)->after('is_selected');

            $table->unique(['site_id', 'short_code'], 'articles_site_short_code_uniq');
            $table->index(['site_id', 'format', 'published_at'], 'articles_site_format_pub_idx');
        });

        $service = app(ArticleShortLinkService::class);

        Article::query()->withoutGlobalScopes()->whereNull('short_code')->orderBy('id')->chunkById(200, function ($articles) use ($service): void {
            foreach ($articles as $article) {
                $service->assignIfMissing($article);
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['video_media_id']);
            $table->dropUnique(['site_id', 'short_code']);
            $table->dropIndex(['site_id', 'format', 'published_at']);
            $table->dropColumn([
                'format',
                'short_code',
                'photographer',
                'gallery_caption',
                'video_media_id',
                'video_embed_url',
                'video_duration_seconds',
                'show_combined_media_badge',
            ]);
        });
    }
};