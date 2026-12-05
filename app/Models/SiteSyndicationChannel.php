<?php

namespace App\Models;

use App\Enums\SyndicationPlatform;
use App\Support\Tenancy\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class SiteSyndicationChannel extends Model
{
    use BelongsToSite;

    protected $fillable = [
        'site_id',
        'platform',
        'is_enabled',
        'bot_token',
        'chat_id',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SyndicationPlatform::class,
            'is_enabled' => 'boolean',
            'bot_token' => 'encrypted',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ArticleSyndicationLog::class);
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_syndication_channels')->withTimestamps();
    }

    public function displayLabel(): string
    {
        $label = $this->platform instanceof SyndicationPlatform
            ? $this->platform->label()
            : (string) $this->platform;

        if (filled($this->label)) {
            $label .= ' — '.$this->label;
        }

        return $label;
    }

    /**
     * Labels for the article form. Does not select bot_token so a bad ciphertext
     * cannot take down the edit page.
     *
     * @return array<int, string>
     */
    public static function enabledOptionsForSite(mixed $siteId): array
    {
        if (! $siteId || ! Schema::hasTable((new static)->getTable())) {
            return [];
        }

        return static::query()
            ->withoutGlobalScopes()
            ->where('site_id', (int) $siteId)
            ->where('is_enabled', true)
            ->orderBy('id')
            ->get(['id', 'platform', 'label'])
            ->mapWithKeys(fn (self $channel): array => [$channel->id => $channel->displayLabel()])
            ->all();
    }
}