<?php

namespace App\Models;

use App\Enums\ArticleFormat;
use App\Enums\ArticleStatus;
use App\Services\Editorial\ArticleShortLinkService;
use App\Support\Tenancy\BelongsToSite;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use BelongsToSite, HasFactory, SoftDeletes;

    protected $fillable = [
        'site_id',
        'category_id',
        'author_id',
        'editor_id',
        'created_by',
        'updated_by',
        'published_by',
        'featured_media_id',
        'video_media_id',
        'format',
        'short_code',
        'photographer',
        'gallery_caption',
        'video_embed_url',
        'video_duration_seconds',
        'show_combined_media_badge',
        'title',
        'slug',
        'summary',
        'body',
        'content_blocks',
        'status',
        'is_featured',
        'is_selected',
        'scheduled_for',
        'published_at',
        'meta_title',
        'meta_description',
        'rejection_reason',
        'editor_note',
        'revision_count',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'format' => ArticleFormat::class,
            'status' => ArticleStatus::class,
            'show_combined_media_badge' => 'boolean',
            'video_duration_seconds' => 'integer',
            'is_featured' => 'boolean',
            'is_selected' => 'boolean',
            'scheduled_for' => 'datetime',
            'published_at' => 'datetime',
            'revision_count' => 'integer',
            'view_count' => 'integer',
            'content_blocks' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function coverUrl(): ?string
    {
        return $this->featuredMedia?->publicUrl();
    }

    public function videoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'video_media_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Article $article): void {
            if (blank($article->short_code) && $article->site_id) {
                $article->short_code = app(ArticleShortLinkService::class)
                    ->generateForSite((int) $article->site_id);
            }

            if (blank($article->format)) {
                $article->format = ArticleFormat::Text;
            }
        });
    }

    public function shortLinkUrl(): ?string
    {
        return app(ArticleShortLinkService::class)->publicShortUrl($this);
    }

    public function displayTitle(): string
    {
        $title = $this->title;
        if ($this->show_combined_media_badge && $this->format === ArticleFormat::Mixed) {
            return trim($title.' + عکس و فیلم');
        }

        return $title;
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(ArticleKeyword::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->orderByDesc('version');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ArticleAttachment::class)->orderBy('sort_order');
    }

    public function syndicationChannels(): BelongsToMany
    {
        return $this->belongsToMany(
            SiteSyndicationChannel::class,
            'article_syndication_channels',
        )->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function selectedSyndicationChannelIds(): array
    {
        if (! Schema::hasTable('article_syndication_channels')) {
            return [];
        }

        return $this->syndicationChannels()
            ->allRelatedIds()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDueForPublish(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Scheduled)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now());
    }

    public function isEditableContent(): bool
    {
        return in_array($this->status, [
            ArticleStatus::Draft,
            ArticleStatus::Rejected,
            ArticleStatus::Approved,
            ArticleStatus::Published,
        ], true);
    }
}
