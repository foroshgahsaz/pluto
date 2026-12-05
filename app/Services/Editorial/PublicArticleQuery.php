<?php

namespace App\Services\Editorial;

use App\Enums\ArticleFormat;
use App\Models\Article;
use App\Support\Tenancy\SiteContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Published-article queries for the public website (site-scoped via SiteContext).
 */
class PublicArticleQuery
{
    public function __construct(
        protected SiteContext $siteContext,
    ) {}

    public function latest(int $limit = 10): Collection
    {
        return $this->publishedBase()->with(['category', 'featuredMedia'])->latest('published_at')->limit($limit)->get();
    }

    public function featured(int $limit = 5): Collection
    {
        return $this->publishedBase()->with(['category', 'featuredMedia'])->where('is_featured', true)->latest('published_at')->limit($limit)->get();
    }

    public function selected(int $limit = 5): Collection
    {
        return $this->publishedBase()->with(['category', 'featuredMedia'])->where('is_selected', true)->latest('published_at')->limit($limit)->get();
    }

    public function byCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->publishedBase()
            ->with(['category', 'featuredMedia'])
            ->where('category_id', $categoryId)
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function search(string $term, int $perPage = 15): LengthAwarePaginator
    {
        $term = trim($term);

        return $this->publishedBase()
            ->with(['category', 'featuredMedia'])
            ->where(function (Builder $query) use ($term): void {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('summary', 'like', "%{$term}%")
                    ->orWhere('body', 'like', "%{$term}%");
            })
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function findPublishedBySlug(string $slug): ?Article
    {
        return $this->publishedBase()
            ->where('slug', $slug)
            ->with([
                'category',
                'author',
                'tags',
                'keywords',
                'featuredMedia',
                'videoMedia',
                'attachments.media',
            ])
            ->first();
    }

    public function findPublishedByShortCode(string $code): ?Article
    {
        return $this->publishedBase()
            ->where('short_code', $code)
            ->first();
    }

    /**
     * @param  list<ArticleFormat>  $formats
     */
    public function byFormats(array $formats, int $perPage = 15): LengthAwarePaginator
    {
        $values = collect($formats)->map(fn (ArticleFormat $f) => $f->value)->all();

        return $this->publishedBase()
            ->whereIn('format', $values)
            ->latest('published_at')
            ->with(['featuredMedia', 'category'])
            ->paginate($perPage);
    }

    public function take(string $source, int $limit = 10, ?int $categoryId = null): Collection
    {
        $limit = max(1, min($limit, 50));

        if ($source === 'photo') {
            return $this->latestPhoto($limit);
        }

        if ($source === 'video') {
            return $this->latestVideo($limit);
        }

        if ($source === 'category' && (int) $categoryId <= 0) {
            return new Collection;
        }

        $query = $this->publishedBase()
            ->with(['category', 'featuredMedia'])
            ->latest('published_at');

        $query = match ($source) {
            'featured' => $query->where('is_featured', true),
            'selected' => $query->where('is_selected', true),
            'category' => $query->where('category_id', (int) $categoryId),
            default => $query,
        };

        return $query->limit($limit)->get();
    }

    public function latestPhoto(int $limit = 10): Collection
    {
        return $this->publishedBase()
            ->whereIn('format', collect(ArticleFormat::forPhotoArchive())->map->value->all())
            ->latest('published_at')
            ->limit($limit)
            ->with(['featuredMedia'])
            ->get();
    }

    public function latestVideo(int $limit = 10): Collection
    {
        return $this->publishedBase()
            ->whereIn('format', collect(ArticleFormat::forVideoArchive())->map->value->all())
            ->latest('published_at')
            ->limit($limit)
            ->with(['featuredMedia', 'videoMedia'])
            ->get();
    }

    public function archive(int $perPage = 20): LengthAwarePaginator
    {
        return $this->publishedBase()->with(['category', 'featuredMedia'])->latest('published_at')->paginate($perPage);
    }

    public function forFeed(int $limit = 50): Collection
    {
        return $this->publishedBase()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function forSitemap(int $limit = 5000): Collection
    {
        return $this->publishedBase()
            ->latest('published_at')
            ->limit($limit)
            ->get(['id', 'site_id', 'slug', 'published_at', 'updated_at']);
    }

    protected function publishedBase(): Builder
    {
        $query = Article::query()->published();

        if ($siteId = $this->siteContext->id()) {
            $query->where('site_id', $siteId);
        }

        return $query;
    }
}
