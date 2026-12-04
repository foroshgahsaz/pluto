<?php

namespace App\Services\Editorial;

use App\Enums\ArticleFormat;
use App\Models\Article;
use App\Models\Tag;

class SyncArticleFormatTags
{
    public function handle(Article $article): void
    {
        $format = $article->format instanceof ArticleFormat
            ? $article->format
            : ArticleFormat::from((string) $article->format);

        $names = match ($format) {
            ArticleFormat::Photo => ['تصویری'],
            ArticleFormat::Video => ['ویدیویی'],
            ArticleFormat::Mixed => ['تصویری', 'ویدیویی'],
            default => [],
        };

        if ($names === []) {
            return;
        }

        $tagIds = [];
        foreach ($names as $name) {
            if ($name === null) {
                continue;
            }
            $slug = match ($name) {
                'تصویری' => 'photo',
                'ویدیویی' => 'video',
                default => str($name)->slug()->toString() ?: 'tag-'.md5($name),
            };

            $tag = Tag::query()
                ->withoutGlobalScopes()
                ->firstOrCreate(
                    ['site_id' => $article->site_id, 'slug' => $slug],
                    ['name' => $name],
                );
            $tagIds[] = $tag->id;
        }

        if ($tagIds !== []) {
            $article->tags()->syncWithoutDetaching($tagIds);
        }
    }
}