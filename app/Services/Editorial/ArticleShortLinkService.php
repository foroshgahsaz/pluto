<?php

namespace App\Services\Editorial;

use App\Models\Article;
use Illuminate\Support\Str;

class ArticleShortLinkService
{
    public function assignIfMissing(Article $article): Article
    {
        if (filled($article->short_code)) {
            return $article;
        }

        $article->short_code = $this->generateForSite((int) $article->site_id);
        $article->saveQuietly();

        return $article;
    }

    public function generateForSite(int $siteId): string
    {
        do {
            $code = Str::lower(Str::random(7));
        } while (
            Article::query()
                ->withoutGlobalScopes()
                ->where('site_id', $siteId)
                ->where('short_code', $code)
                ->exists()
        );

        return $code;
    }

    public function publicShortUrl(Article $article): ?string
    {
        if (! filled($article->short_code)) {
            return null;
        }

        $article->loadMissing('site');
        $slug = $article->site?->slug;
        if (! $slug) {
            return null;
        }

        return route('public.article.short', ['site' => $slug, 'code' => $article->short_code]);
    }
}