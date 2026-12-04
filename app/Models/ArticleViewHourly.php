<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleViewHourly extends Model
{
    public $timestamps = false;

    protected $table = 'article_view_hourly';

    protected $fillable = [
        'article_id',
        'hour_start',
        'views',
    ];

    protected function casts(): array
    {
        return [
            'hour_start' => 'datetime',
            'views' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}