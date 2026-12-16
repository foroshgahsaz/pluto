<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Support\Tenancy\BelongsToSite;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use BelongsToSite, HasFactory, SoftDeletes;

    protected $fillable = [
        'site_id',
        'title',
        'slug',
        'body',
        'blocks',
        'status',
        'is_home',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'blocks' => 'array',
            'is_home' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            if (! $page->is_home) {
                return;
            }

            static::query()
                ->where('site_id', $page->site_id)
                ->when($page->exists, fn ($query) => $query->whereKeyNot($page->getKey()))
                ->where('is_home', true)
                ->update(['is_home' => false]);
        });
    }
}
