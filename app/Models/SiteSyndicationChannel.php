<?php

namespace App\Models;

use App\Enums\SyndicationPlatform;
use App\Support\Tenancy\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}