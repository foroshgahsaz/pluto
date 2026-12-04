<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleSyndicationLog extends Model
{
    protected $fillable = [
        'article_id',
        'site_syndication_channel_id',
        'status',
        'response_excerpt',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(SiteSyndicationChannel::class, 'site_syndication_channel_id');
    }
}