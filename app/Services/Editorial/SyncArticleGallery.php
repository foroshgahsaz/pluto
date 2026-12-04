<?php

namespace App\Services\Editorial;

use App\Models\Article;
use App\Models\ArticleAttachment;
use App\Models\Media;

class SyncArticleGallery
{
    /**
     * @param  list<int|string>|null  $mediaIds
     */
    public function handle(Article $article, ?array $mediaIds): void
    {
        $ids = collect($mediaIds ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(30)
            ->values();

        if ($ids->isEmpty()) {
            ArticleAttachment::query()
                ->where('article_id', $article->id)
                ->delete();

            return;
        }

        $allowed = Media::query()
            ->withoutGlobalScopes()
            ->where('site_id', $article->site_id)
            ->whereIn('id', $ids->all())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ordered = array_values(array_intersect($ids->all(), $allowed));

        $existing = ArticleAttachment::query()
            ->where('article_id', $article->id)
            ->pluck('id', 'media_id');

        foreach ($ordered as $sort => $mediaId) {
            if ($existing->has($mediaId)) {
                ArticleAttachment::query()->whereKey($existing->get($mediaId))->update(['sort_order' => $sort]);

                continue;
            }

            ArticleAttachment::query()->create([
                'article_id' => $article->id,
                'site_id' => $article->site_id,
                'media_id' => $mediaId,
                'sort_order' => $sort,
            ]);
        }

        ArticleAttachment::query()
            ->where('article_id', $article->id)
            ->whereNotIn('media_id', $ordered)
            ->delete();
    }
}